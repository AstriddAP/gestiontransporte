<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ViajeResource\Pages;
use App\Models\Conductor;
use App\Models\User;
use App\Models\Viaje;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ViajeResource extends Resource
{
    protected static ?string $model = Viaje::class;

    protected static ?string $navigationIcon = 'heroicon-o-map-pin';

    protected static ?string $navigationLabel = 'Viajes';

    protected static ?string $modelLabel = 'Viaje';

    protected static ?string $pluralModelLabel = 'Viajes';

    protected static ?int $navigationSort = 6;

    public static function canViewAny(): bool
    {
        $user = auth()->user();
        if (!$user) return false;
        if ($user->esConductor()) return false;
        return $user->esSistemas() || $user->tieneModulo('viajes');
    }

    public static function canCreate(): bool
    {
        $user = auth()->user();
        if (!$user) return false;
        if ($user->esConductor()) return false;
        return $user->esSistemas() || $user->tieneModulo('viajes') || $user->tienePermiso('viajes.crear');
    }

    public static function canEdit($record): bool
    {
        if ($record->estaBloqueado()) {
            return false;
        }

        return auth()->user()?->tienePermiso('viajes.editar') ?? false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()
            ->with(['empresa', 'conductor', 'liquidacion']);

        $user = auth()->user();
        if ($user && !$user->esSistemas()) {
            $query->where('empresa_id', $user->empresa_id);
        }

        return $query;
    }

    public static function form(Form $form): Form
    {
        $user = auth()->user();

        return $form
            ->schema([
                Forms\Components\Group::make()->schema([
                    Forms\Components\Section::make('Datos del Viaje y Conductor')->schema([
                        Forms\Components\Select::make('empresa_id')
                            ->label('Empresa')
                            ->relationship('empresa', 'razon_social')
                            ->default(fn() => auth()->user()?->empresa_id)
                            ->visible(fn() => auth()->user()?->esSistemas())
                            ->required(),

                        Forms\Components\Select::make('conductor_id')
                            ->relationship('conductor', 'nombres', function (Builder $query) use ($user) {
                                if ($user && !$user->esSistemas()) {
                                    $query->where('empresa_id', $user->empresa_id);
                                }
                            })
                            ->getOptionLabelFromRecordUsing(fn(Conductor $record) => "{$record->nombres} {$record->apellidos}")
                            ->searchable(['nombres', 'apellidos', 'dni'])
                            ->label('Conductor (Hereda Vehículo)')
                            ->preload()
                            ->required(),

                        Forms\Components\TextInput::make('campo_destino')
                            ->label('Campo')
                            ->placeholder('Ej: Moncada 1')
                            ->maxLength(255),
                    ])->columns(2),

                    Forms\Components\Section::make('Pesos y Fechas (Balanza)')->schema([
                        Forms\Components\DateTimePicker::make('fecha_hora_ingreso')
                            ->label('Fecha/Hora Ingreso')
                            ->native(false)
                            ->displayFormat('d/m/Y H:i')
                            ->seconds(false),

                        Forms\Components\TextInput::make('peso_ingreso_kg')
                            ->label('Peso Ingreso / Tara (kg)')
                            ->numeric()
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn(Forms\Get $get, Forms\Set $set) => static::calcularPesoNeto($get, $set)),

                        Forms\Components\DateTimePicker::make('fecha_hora_salida')
                            ->label('Fecha/Hora Salida')
                            ->native(false)
                            ->displayFormat('d/m/Y H:i')
                            ->seconds(false),

                        Forms\Components\TextInput::make('peso_salida_kg')
                            ->label('Peso Salida / Bruto (kg)')
                            ->numeric()
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn(Forms\Get $get, Forms\Set $set) => static::calcularPesoNeto($get, $set)),

                        Forms\Components\TextInput::make('peso_neto_kg')
                            ->label('Peso Neto (kg)')
                            ->numeric()
                            ->helperText('Se calcula automáticamente (Bruto - Tara) o puedes ingresarlo directamente.'),
                    ])->columns(2),
                ])->columnSpan(['lg' => 2]),

                Forms\Components\Group::make()->schema([
                    Forms\Components\Section::make('Foto del Ticket')->schema([
                        Forms\Components\FileUpload::make('foto_ticket_path')
                            ->disk('public')
                            ->label(fn(string $operation) => $operation === 'create' ? 'Fotos de Tickets (Puedes seleccionar varias)' : 'Cambiar Foto de Ticket')
                            ->image()
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'image/jpg'])
                            ->imageResizeMode('contain')
                            ->imageResizeTargetWidth('1600')
                            ->imageResizeTargetHeight('1600')
                            ->imageResizeUpscale(false)
                            ->multiple(fn(string $operation) => $operation === 'create')
                            ->maxParallelUploads(1)
                            ->reorderable()
                            ->directory('tickets-balanza')
                            ->maxSize(25600)
                            ->maxFiles(30)
                            ->uploadingMessage('Subiendo tickets... Por favor espera.')
                            ->imagePreviewHeight('280')
                            ->openable()
                            ->downloadable()
                            ->nullable()
                            ->helperText('Puedes seleccionar varias imágenes a la vez. Cada ticket procesará automáticamente sus fechas, pesos y destino con IA.'),
                    ]),
                ])->columnSpan(['lg' => 1]),
            ])->columns(3);
    }

    public static function calcularPesoNeto(Forms\Get $get, Forms\Set $set): void
    {
        $bruto = floatval($get('peso_salida_kg') ?? 0);
        $tara = floatval($get('peso_ingreso_kg') ?? 0);

        if ($bruto > 0 && $tara > 0) {
            $set('peso_neto_kg', round($bruto - $tara, 3));
        }
    }

    public static function table(Table $table): Table
    {
        return $table
            ->poll('10s')
            ->columns([
                Tables\Columns\TextColumn::make('rowIndex')
                    ->label('#')
                    ->rowIndex(),
                Tables\Columns\TextColumn::make('empresa.prefijo_codigo')
                    ->label('Empresa')
                    ->badge()
                    ->color('primary')
                    ->visible(fn() => auth()->user()?->esSistemas()),
                Tables\Columns\TextColumn::make('conductor')
                    ->label('Conductor')
                    ->formatStateUsing(fn($record) => $record->conductor ? "{$record->conductor->nombres} {$record->conductor->apellidos}" : '-')
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->whereHas('conductor', function ($q) use ($search) {
                            $q->where('nombres', 'like', "%{$search}%")
                                ->orWhere('apellidos', 'like', "%{$search}%")
                                ->orWhere('dni', 'like', "%{$search}%");
                        });
                    }),
                Tables\Columns\TextColumn::make('campo_destino')
                    ->label('Destino')
                    ->searchable(),
                Tables\Columns\TextColumn::make('fecha_hora_ingreso')
                    ->label('Hora Entrada')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
                Tables\Columns\TextColumn::make('fecha_hora_salida')
                    ->label('Hora Salida')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
                Tables\Columns\TextColumn::make('peso_neto_kg')
                    ->label('Peso Neto (kg)')
                    ->numeric(decimalPlaces: 3)
                    ->sortable(),
                Tables\Columns\IconColumn::make('esta_bloqueado')
                    ->label('Bloqueado')
                    ->boolean()
                    ->state(fn(Viaje $record) => $record->estaBloqueado())
                    ->trueIcon('heroicon-s-lock-closed')
                    ->falseIcon('heroicon-o-lock-open')
                    ->trueColor('danger')
                    ->falseColor('gray'),
            ])
            ->defaultSort('fecha_hora_salida', 'desc')
            ->filters([
                Tables\Filters\Filter::make('fechas')
                    ->form([
                        Forms\Components\DatePicker::make('fecha_desde')
                            ->label('Desde')
                            ->native(false)
                            ->displayFormat('d/m/Y')
                            ->placeholder('dd/mm/aaaa'),
                        Forms\Components\DatePicker::make('fecha_hasta')
                            ->label('Hasta')
                            ->native(false)
                            ->displayFormat('d/m/Y')
                            ->placeholder('dd/mm/aaaa'),
                    ])
                    ->columns(2)
                    ->query(function (Builder $query, array $data): Builder {
                        $fechaDesde = !empty($data['fecha_desde']) ? \Illuminate\Support\Carbon::parse($data['fecha_desde'])->toDateString() : null;
                        $fechaHasta = !empty($data['fecha_hasta']) ? \Illuminate\Support\Carbon::parse($data['fecha_hasta'])->toDateString() : null;

                        return $query
                            ->when(
                                $fechaDesde,
                                fn(Builder $query, $date): Builder => $query->whereDate('fecha_hora_salida', '>=', $date),
                            )
                            ->when(
                                $fechaHasta,
                                fn(Builder $query, $date): Builder => $query->whereDate('fecha_hora_salida', '<=', $date),
                            );
                    }),

                Tables\Filters\SelectFilter::make('conductor_id')
                    ->label('Filtrar por Conductor')
                    ->relationship('conductor', 'nombres', function (Builder $query) {
                        $user = auth()->user();
                        if ($user && !$user->esSistemas()) {
                            $query->where('empresa_id', $user->empresa_id);
                        }
                    })
                    ->getOptionLabelFromRecordUsing(fn(Conductor $record) => "{$record->nombres} {$record->apellidos}")
                    ->searchable()
                    ->preload(),

                Tables\Filters\SelectFilter::make('campo_destino')
                    ->label('Filtrar por Destino')
                    ->options(
                        fn() => Viaje::withoutGlobalScope('no_eliminados')
                            ->whereNotNull('campo_destino')
                            ->where('campo_destino', '!=', '')
                            ->distinct()
                            ->pluck('campo_destino', 'campo_destino')
                            ->toArray()
                    )
                    ->searchable(),

                Tables\Filters\SelectFilter::make('esta_bloqueado')
                    ->label('Estado Bloqueo')
                    ->options([
                        'bloqueado' => 'Bloqueado (Cerrado)',
                        'abierto' => 'Abierto (Editable)',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        if ($data['value'] === 'bloqueado') {
                            return $query->whereHas('liquidacion', fn($q) => $q->where('estado', 'C'));
                        }
                        if ($data['value'] === 'abierto') {
                            return $query->where(function ($q) {
                                $q->whereNull('liquidacion_id')
                                    ->orWhereHas('liquidacion', fn($sub) => $sub->where('estado', '!=', 'C'));
                            });
                        }
                        return $query;
                    }),

                Tables\Filters\SelectFilter::make('empresa_id')
                    ->label('Filtrar por Empresa')
                    ->relationship('empresa', 'razon_social')
                    ->visible(fn() => auth()->user()?->esSistemas()),
            ])
            ->actions([
                Tables\Actions\Action::make('ver_ticket')
                    ->label('Ticket')
                    ->icon('heroicon-o-document-magnifying-glass')
                    ->color('info')
                    ->url(fn(Viaje $record) => route('viajes.ticket-foto', $record))
                    ->openUrlInNewTab()
                    ->visible(fn(Viaje $record) => filled($record->foto_ticket_path)),
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('eliminar_suave')
                    ->label('Eliminar')
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('¿Eliminar viaje?')
                    ->modalDescription('Este registro pasará al historial de auditoría y no se eliminará físicamente.')
                    ->hidden(fn(Viaje $record) => $record->estaBloqueado() || !(auth()->user()?->tienePermiso('viajes.eliminar') ?? false))
                    ->action(function (Viaje $record) {
                        $record->update(['estado' => '*']);
                    }),
            ])
            ->bulkActions([
                // Deshabilitado borrado masivo por seguridad contable
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListViajes::route('/'),
            'create' => Pages\CreateViaje::route('/create'),
            'edit' => Pages\EditViaje::route('/{record}/edit'),
        ];
    }
}
