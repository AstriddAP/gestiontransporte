<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ConductorViajeResource\Pages;
use App\Filament\Conductor\Resources\ViajeResource\RelationManagers;
use App\Models\Viaje;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class ConductorViajeResource extends Resource
{
    protected static ?string $model = Viaje::class;

    protected static ?string $navigationIcon = 'heroicon-o-map-pin';

    protected static ?string $navigationLabel = 'Viajes';
    protected static ?string $modelLabel = 'Viaje';

    protected static ?int $navigationSort = 1;

    public static function canViewAny(): bool
    {
        return auth()->user()?->esConductor() ?? false;
    }

    public static function getEloquentQuery(): Builder
    {
        $conductorId = auth()->user()?->conductor?->id;

        return parent::getEloquentQuery()
            ->where('conductor_id', $conductorId);
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Registrar Nuevo Viaje')
                    ->description('Por favor, toma una foto clara de tu constancia de balanza.')
                    ->schema([
                        Forms\Components\Placeholder::make('alerta_conductor_sin_ficha')
                            ->label('Aviso Importante')
                            ->content('Tu usuario no tiene una ficha de conductor asignada en el sistema. Por favor, comunícate con administración.')
                            ->visible(fn () => empty(auth()->user()?->conductor?->id))
                            ->extraAttributes(['class' => 'p-4 bg-danger-50 text-danger-700 rounded-lg dark:bg-danger-900/50 dark:text-danger-200 border border-danger-200 dark:border-danger-800']),

                        Forms\Components\Hidden::make('conductor_id')
                            ->default(fn() => auth()->user()?->conductor?->id),

                        Forms\Components\FileUpload::make('foto_ticket_path')
                            ->disk('public')
                            ->label(fn(string $operation) => $operation === 'create' ? 'Tomar Fotos / Subir Tickets (Puedes seleccionar varias)' : 'Cambiar Foto de Ticket')
                            ->image()
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                            ->imageResizeMode('contain')
                            ->imageResizeTargetWidth('1600')
                            ->imageResizeUpscale(false)
                            ->multiple(fn(string $operation) => $operation === 'create')
                            ->reorderable()
                            ->directory('tickets-balanza')
                            ->maxSize(25600)
                            ->maxFiles(20)
                            ->uploadingMessage('Subiendo tickets... Por favor espera.')
                            ->required(fn(string $operation) => $operation === 'create')
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->poll('10s')
            ->defaultPaginationPageOption(15)
            ->columns([
                Tables\Columns\ImageColumn::make('foto_ticket_path')
                    ->disk('public')
                    ->label('Foto')
                    ->circular()
                    ->url(fn($record) => filled($record->foto_ticket_path) ? route('viajes.ticket-foto', $record) : null)
                    ->openUrlInNewTab(),
                Tables\Columns\TextColumn::make('fecha_hora_ingreso')
                    ->label('Hora Entrada')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(query: function (Builder $query, string $direction): Builder {
                        return $query->orderByRaw("fecha_hora_ingreso IS NULL DESC, fecha_hora_ingreso {$direction}, id DESC");
                    })
                    ->placeholder('Procesando OCR...'),
                Tables\Columns\TextColumn::make('fecha_hora_salida')
                    ->label('Hora Salida')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(query: function (Builder $query, string $direction): Builder {
                        return $query->orderByRaw("fecha_hora_salida IS NULL DESC, fecha_hora_salida {$direction}, id DESC");
                    })
                    ->placeholder('Procesando OCR...'),
                Tables\Columns\TextColumn::make('campo_destino')
                    ->label('Destino')
                    ->badge(fn($state) => str_contains((string)$state, 'No es tuyo') || str_contains((string)$state, 'No procesado'))
                    ->color(fn($state) => (str_contains((string)$state, 'No es tuyo') || str_contains((string)$state, 'No procesado')) ? 'danger' : null)
                    ->placeholder('En espera de IA'),
                Tables\Columns\TextColumn::make('peso_neto_kg')
                    ->label('Peso Neto (kg)')
                    ->numeric(decimalPlaces: 2)
                    ->placeholder('0.00'),
                Tables\Columns\TextColumn::make('costo_combustible_asignado')
                    ->label('Petróleo Asignado')
                    ->money('PEN')
                    ->visible(false) // Oculto por seguridad: el conductor no debe ver precios de combustible
                    ->placeholder('S/ 0.00'),
            ])
            ->defaultSort('fecha_hora_salida', 'desc')
            ->filtersLayout(Tables\Enums\FiltersLayout::AboveContent)
            ->filtersFormColumns(1)
            ->filters([
                Tables\Filters\Filter::make('fechas')
                    ->form([
                        Forms\Components\Select::make('periodo_rapido')
                            ->label('Período Rápido')
                            ->placeholder('Personalizado')
                            ->options([
                                'esta_semana' => 'Semana Actual',
                                'mes_actual' => 'Mes Actual',
                                'mes_activo' => 'Último Mes Operativo',
                                'todo' => 'Histórico Completo',
                            ])
                            ->default('esta_semana')
                            ->live()
                            ->afterStateHydrated(function ($state, Forms\Set $set, Forms\Get $get) {
                                if (blank($get('fecha_desde')) && blank($get('fecha_hasta'))) {
                                    $set('fecha_desde', now()->startOfWeek()->toDateString());
                                    $set('fecha_hasta', now()->endOfWeek()->toDateString());
                                }
                            })
                            ->afterStateUpdated(function ($state, Forms\Set $set) {
                                if ($state === 'esta_semana') {
                                    $set('fecha_desde', now()->startOfWeek()->toDateString());
                                    $set('fecha_hasta', now()->endOfWeek()->toDateString());
                                } elseif ($state === 'mes_actual') {
                                    $set('fecha_desde', now()->startOfMonth()->toDateString());
                                    $set('fecha_hasta', now()->endOfMonth()->toDateString());
                                } elseif ($state === 'mes_activo') {
                                    $conductorId = auth()->user()?->conductor?->id;
                                    $ult = \App\Models\Viaje::when($conductorId, fn($q) => $q->where('conductor_id', $conductorId))
                                        ->whereNotNull('fecha_hora_salida')
                                        ->orderBy('fecha_hora_salida', 'desc')
                                        ->first();
                                    if ($ult && $ult->fecha_hora_salida) {
                                        $f = \Carbon\Carbon::parse($ult->fecha_hora_salida);
                                        $set('fecha_desde', $f->copy()->startOfMonth()->toDateString());
                                        $set('fecha_hasta', $f->copy()->endOfMonth()->toDateString());
                                    }
                                } elseif ($state === 'todo') {
                                    $set('fecha_desde', null);
                                    $set('fecha_hasta', null);
                                }
                            })
                            ->native(false),

                        Forms\Components\DatePicker::make('fecha_desde')
                            ->label('Fecha Desde')
                            ->default(now()->startOfWeek()->toDateString())
                            ->native(false)
                            ->displayFormat('d/m/Y')
                            ->live()
                            ->placeholder('dd/mm/aaaa')
                            ->afterStateUpdated(fn (Forms\Set $set) => $set('periodo_rapido', null)),

                        Forms\Components\DatePicker::make('fecha_hasta')
                            ->label('Fecha Hasta')
                            ->default(now()->endOfWeek()->toDateString())
                            ->native(false)
                            ->displayFormat('d/m/Y')
                            ->live()
                            ->placeholder('dd/mm/aaaa')
                            ->afterStateUpdated(fn (Forms\Set $set) => $set('periodo_rapido', null)),
                    ])
                    ->columns([
                        'default' => 1,
                        'sm' => 3,
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        $fechaDesde = !empty($data['fecha_desde']) ? \Illuminate\Support\Carbon::parse($data['fecha_desde'])->toDateString() : null;
                        $fechaHasta = !empty($data['fecha_hasta']) ? \Illuminate\Support\Carbon::parse($data['fecha_hasta'])->toDateString() : null;

                        return $query
                            ->when(
                                $fechaDesde,
                                fn(Builder $query, $date): Builder => $query->where(function ($q) use ($date) {
                                    $q->whereDate('fecha_hora_salida', '>=', $date)
                                      ->orWhereNull('fecha_hora_salida');
                                })
                            )
                            ->when(
                                $fechaHasta,
                                fn(Builder $query, $date): Builder => $query->where(function ($q) use ($date) {
                                    $q->whereDate('fecha_hora_salida', '<=', $date)
                                      ->orWhereNull('fecha_hora_salida');
                                })
                            );
                    }),
            ])
            ->recordAction('ver_imagen')
            ->actions([
                Tables\Actions\Action::make('ver_imagen')
                    ->label('Ver')
                    ->icon('heroicon-o-eye')
                    ->color('info')
                    ->modalHeading('Foto del Ticket')
                    ->modalContent(fn(Viaje $record) => filled($record->foto_ticket_path)
                        ? new \Illuminate\Support\HtmlString('<div class="flex justify-center p-2"><img src="' . route('viajes.ticket-foto', $record) . '" alt="Foto Ticket" class="rounded-xl max-h-[75vh] w-auto object-contain shadow-md" style="max-width: 100%;"></div>')
                        : new \Illuminate\Support\HtmlString('<p class="text-center text-gray-500 py-4">No hay foto disponible para este viaje.</p>')
                    )
                    ->modalSubmitAction(false)
                    ->modalCancelAction(false),
                Tables\Actions\Action::make('reprocesar_ia')
                    ->label('Reintentar OCR')
                    ->icon('heroicon-o-arrow-path')
                    ->color('warning')
                    ->visible(fn(Viaje $record) => empty($record->fecha_hora_salida) || empty($record->peso_neto_kg))
                    ->requiresConfirmation()
                    ->modalHeading('Reintentar lectura con IA')
                    ->modalDescription('Se enviará la foto nuevamente al servicio de IA para extraer fechas, horas y pesos automáticamente.')
                    ->action(function (Viaje $record) {
                        if (empty($record->foto_ticket_path)) {
                            Notification::make()
                                ->title('Sin foto')
                                ->body('Este registro no tiene una foto de ticket adjunta.')
                                ->warning()
                                ->send();
                            return;
                        }

                        $ocrService = app(\App\Services\IAOcrService::class);
                        $data = $ocrService->extractDataFromTicket($record->foto_ticket_path);

                        if ($data) {
                            $conductor = $record->conductor;
                            $user = $conductor?->user;

                            if (!empty($data['chofer']) && !$ocrService->validarCoincidenciaConductor($data['chofer'], $conductor, $user)) {
                                $record->update([
                                    'campo_destino' => "⚠️ Ticket de {$data['chofer']} (No es tuyo - No procesado)",
                                ]);

                                Notification::make()
                                    ->title('Ticket no coincide')
                                    ->body("El ticket indica como chofer a: {$data['chofer']}, que no corresponde a este conductor.")
                                    ->danger()
                                    ->send();
                                return;
                            }

                            $bruto = $data['peso_salida_kg'] ?? $record->peso_salida_kg;
                            $tara = $data['peso_ingreso_kg'] ?? $record->peso_ingreso_kg;
                            $neto = 0;
                            if (is_numeric($bruto) && is_numeric($tara)) {
                                $neto = abs(floatval($bruto) - floatval($tara));
                            }

                            $record->update([
                                'fecha_hora_ingreso' => $data['fecha_hora_ingreso'] ?? $record->fecha_hora_ingreso,
                                'peso_ingreso_kg' => $tara,
                                'fecha_hora_salida' => $data['fecha_hora_salida'] ?? $record->fecha_hora_salida,
                                'peso_salida_kg' => $bruto,
                                'peso_neto_kg' => $neto > 0 ? $neto : null,
                                'campo_destino' => $data['observacion'] ?? $record->campo_destino,
                            ]);

                            Notification::make()
                                ->title('Ticket procesado con éxito')
                                ->body('Se extrajeron la hora de entrada, salida y peso neto correctamente.')
                                ->success()
                                ->send();
                        } else {
                            Notification::make()
                                ->title('No se pudo procesar')
                                ->body('La IA no pudo extraer los datos de esta foto. Puedes ingresarlos manualmente con el botón Editar.')
                                ->danger()
                                ->send();
                        }
                    }),
                Tables\Actions\EditAction::make()
                    ->label('Editar'),
            ])
            ->bulkActions([]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListConductorViajes::route('/'),
            'create' => Pages\CreateConductorViaje::route('/create'),
            'edit' => Pages\EditConductorViaje::route('/{record}/edit'),
        ];
    }
}
