<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AbastecimientoPetroleoResource\Pages;
use App\Filament\Resources\AbastecimientoPetroleoResource\RelationManagers;
use App\Models\AbastecimientoPetroleo;
use App\Models\Conductor;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class AbastecimientoPetroleoResource extends Resource
{
    protected static ?string $model = AbastecimientoPetroleo::class;

    protected static ?string $navigationIcon = 'heroicon-o-funnel';

    protected static ?string $navigationLabel = 'Abastecimiento Petróleo';

    protected static ?string $modelLabel = 'Abastecimiento de Petróleo';

    protected static ?string $pluralModelLabel = 'Abastecimientos de Petróleo';

    protected static ?int $navigationSort = 5;

    public static function canViewAny(): bool
    {
        return auth()->check();
    }

    public static function form(Form $form): Form
    {
        $user = auth()->user();
        $isConductor = $user?->esConductor() ?? false;
        $conductorId = $isConductor ? $user?->conductor?->id : null;

        return $form
            ->schema([
                Forms\Components\Select::make('empresa_id')
                    ->label('Empresa')
                    ->relationship('empresa', 'razon_social')
                    ->default(fn() => auth()->user()?->empresa_id)
                    ->visible(fn() => auth()->user()?->esSistemas())
                    ->reactive()
                    ->afterStateUpdated(fn(Forms\Set $set) => $set('conductor_id', null))
                    ->required(),

                $isConductor
                    ? Forms\Components\Hidden::make('conductor_id')
                    ->default($conductorId)
                    ->required()
                    : Forms\Components\Select::make('conductor_id')
                    ->relationship('conductor', 'nombres', function (Builder $query, Forms\Get $get) use ($user) {
                        if ($user && $user->esSistemas()) {
                            $empresaId = $get('empresa_id') ?? $user->empresa_id;
                            if ($empresaId) {
                                $query->where('empresa_id', $empresaId);
                            }
                        } elseif ($user) {
                            $query->where('empresa_id', $user->empresa_id);
                        }
                    })
                    ->getOptionLabelFromRecordUsing(fn(Conductor $record) => "{$record->nombres} {$record->apellidos}")
                    ->searchable(['nombres', 'apellidos', 'dni'])
                    ->preload()
                    ->label('Conductor')
                    ->required(),

                Forms\Components\DateTimePicker::make('fecha_hora_abastecimiento')
                    ->label('Fecha y Hora de Abastecimiento')
                    ->default(now())
                    ->required(),

                Forms\Components\TextInput::make('cantidad_galones')
                    ->label('Cantidad de Galones')
                    ->numeric()
                    ->suffix('Galones')
                    ->required(),

                Forms\Components\Select::make('abastecimiento_padre_id')
                    ->label('¿Complementa a una carga anterior?')
                    ->placeholder('Carga principal / independiente')
                    ->options(function (Forms\Get $get, ?\App\Models\AbastecimientoPetroleo $record) {
                        $conductorId = $get('conductor_id') ?? auth()->user()?->conductor?->id;
                        if (!$conductorId) {
                            return [];
                        }

                        return \App\Models\AbastecimientoPetroleo::query()
                            ->where('conductor_id', $conductorId)
                            ->whereNull('abastecimiento_padre_id')
                            ->when($record, fn($q) => $q->where('id', '!=', $record->id))
                            ->orderBy('fecha_hora_abastecimiento', 'desc')
                            ->limit(15)
                            ->get()
                            ->mapWithKeys(function ($item) {
                                $fecha = \Carbon\Carbon::parse($item->fecha_hora_abastecimiento)->format('d/m/Y H:i');
                                return [$item->id => "Carga de {$item->cantidad_galones} Gal - {$fecha}"];
                            });
                    })
                    ->helperText('Opcional. Selecciona si estos galones completan una carga previa (ej: 20 gal + 40 gal).')
                    ->searchable()
                    ->visible(fn(string $operation) => !$isConductor || $operation === 'edit')
                    ->columnSpanFull(),
            ])->columns(2);
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['empresa', 'conductor']);
        $user = auth()->user();

        if ($user?->esConductor()) {
            $conductorId = $user->conductor?->id;
            $query->where('conductor_id', $conductorId);
        } elseif ($user && !$user->esSistemas()) {
            $query->where('empresa_id', $user->empresa_id);
        }

        return $query;
    }

    public static function table(Table $table): Table
    {
        $isConductor = auth()->user()?->esConductor() ?? false;

        return $table
            ->columns([
                Tables\Columns\TextColumn::make('rowIndex')
                    ->label('#')
                    ->rowIndex(),
                Tables\Columns\TextColumn::make('empresa.prefijo_codigo')
                    ->label('Empresa')
                    ->badge()
                    ->color('primary')
                    ->visible(fn() => auth()->user()?->esSistemas()),
                Tables\Columns\TextColumn::make('fecha_hora_abastecimiento')
                    ->label('Fecha y Hora')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
                Tables\Columns\TextColumn::make('conductor')
                    ->label('Conductor')
                    ->formatStateUsing(fn($record) => $record->conductor ? "{$record->conductor->nombres} {$record->conductor->apellidos}" : '-')
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->whereHas('conductor', function ($q) use ($search) {
                            $q->where('nombres', 'like', "%{$search}%")
                                ->orWhere('apellidos', 'like', "%{$search}%")
                                ->orWhere('dni', 'like', "%{$search}%");
                        });
                    })
                    ->hidden($isConductor),
                Tables\Columns\TextColumn::make('cantidad_galones')
                    ->label('Galones')
                    ->suffix(' Gal')
                    ->sortable(),
                Tables\Columns\TextColumn::make('abastecimientoPadre.id')
                    ->label('Agrupado Con')
                    ->formatStateUsing(function ($record) {
                        if ($record->abastecimientoPadre) {
                            $padreFecha = \Carbon\Carbon::parse($record->abastecimientoPadre->fecha_hora_abastecimiento)->format('d/m/Y');
                            return "Unido a carga #{$record->abastecimientoPadre->id} ({$record->abastecimientoPadre->cantidad_galones} Gal - {$padreFecha})";
                        }
                        $hijosCount = $record->abastecimientosHijos()->count();
                        if ($hijosCount > 0) {
                            $galonesExtra = $record->abastecimientosHijos()->sum('cantidad_galones');
                            $totalBloque = $record->cantidad_galones + $galonesExtra;
                            return "Bloque principal ({$totalBloque} Gal total)";
                        }
                        return 'Independiente';
                    })
                    ->badge()
                    ->color(fn($record) => ($record->abastecimiento_padre_id || $record->abastecimientosHijos()->exists()) ? 'success' : 'gray')
                    ->hidden($isConductor),
            ])
            ->actions([Tables\Actions\EditAction::make()])
            ->bulkActions([Tables\Actions\DeleteBulkAction::make()]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAbastecimientoPetroleos::route('/'),
            'create' => Pages\CreateAbastecimientoPetroleo::route('/create'),
            'edit' => Pages\EditAbastecimientoPetroleo::route('/{record}/edit'),
        ];
    }
}
