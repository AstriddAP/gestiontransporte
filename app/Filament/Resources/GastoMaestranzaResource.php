<?php

namespace App\Filament\Resources;

use App\Filament\Resources\GastoMaestranzaResource\Pages;
use App\Filament\Resources\GastoMaestranzaResource\RelationManagers;
use App\Models\GastoMaestranza;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class GastoMaestranzaResource extends Resource
{
    protected static ?string $model = GastoMaestranza::class;

    protected static ?string $navigationIcon = 'heroicon-o-wrench-screwdriver';

    protected static ?string $navigationLabel = 'Gastos Maestranza';

    protected static ?string $modelLabel = 'Gasto de Maestranza';

    protected static ?string $pluralModelLabel = 'Gastos de Maestranza';

    protected static ?int $navigationSort = 4;

    public static function canViewAny(): bool
    {
        return ! (auth()->user()?->esConductor() ?? false);
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['empresa', 'vehiculo']);
        $user = auth()->user();
        if ($user && ! $user->esSistemas()) {
            $query->where('empresa_id', $user->empresa_id);
        }
        return $query;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Datos del Vehículo y Fecha')
                    ->schema([
                        Forms\Components\Select::make('empresa_id')
                            ->label('Empresa')
                            ->relationship('empresa', 'razon_social')
                            ->default(fn() => auth()->user()?->empresa_id)
                            ->visible(fn() => auth()->user()?->esSistemas())
                            ->required(),
                        Forms\Components\Select::make('vehiculo_id')
                            ->relationship('vehiculo', 'placa', function (Builder $query) {
                                $user = auth()->user();
                                if ($user && !$user->esSistemas()) {
                                    $query->where('empresa_id', $user->empresa_id);
                                }
                            })
                            ->label('Vehículo (Tracto)')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Forms\Components\DatePicker::make('fecha_gasto')
                            ->label('Fecha del Gasto')
                            ->default(now()->toDateString())
                            ->required(),
                    ])->columns(2),

                // Para la pantalla de Creación: lista repetible de gastos
                Forms\Components\Section::make('Detalle de Gastos')
                    ->visibleOn('create')
                    ->schema([
                        Forms\Components\Repeater::make('items_gastos')
                            ->label('Gastos a registrar')
                            ->addActionLabel('+ Añadir gasto')
                            ->defaultItems(1)
                            ->reorderable(false)
                            ->schema([
                                Forms\Components\Select::make('categoria')
                                    ->label('Categoría')
                                    ->options(fn() => \App\Models\CategoriaGasto::where('estado', 'A')
                                        ->where(function ($q) {
                                            $user = auth()->user();
                                            if ($user && !$user->esSistemas()) {
                                                $q->where('empresa_id', $user->empresa_id);
                                            }
                                        })
                                        ->pluck('nombre', 'nombre')
                                        ->toArray())
                                    ->searchable()
                                    ->preload()
                                    ->required()
                                    ->createOptionForm([
                                        Forms\Components\TextInput::make('nombre')
                                            ->label('Nombre de la Nueva Categoría')
                                            ->placeholder('Ej: Muelles, Pintura, Carrocería...')
                                            ->required()
                                            ->maxLength(100),
                                    ])
                                    ->createOptionUsing(function (array $data): string {
                                        $nueva = \App\Models\CategoriaGasto::create([
                                            'empresa_id' => auth()->user()?->empresa_id ?? 1,
                                            'nombre' => trim($data['nombre']),
                                            'estado' => 'A',
                                        ]);
                                        return $nueva->nombre;
                                    })
                                    ->columnSpan(1),
                                Forms\Components\TextInput::make('costo')
                                    ->label('Costo Total')
                                    ->numeric()
                                    ->prefix('S/')
                                    ->required()
                                    ->columnSpan(1),
                                Forms\Components\Textarea::make('descripcion')
                                    ->label('Descripción del trabajo realizado')
                                    ->rows(2)
                                    ->nullable()
                                    ->columnSpanFull(),
                            ])
                            ->columns(2),
                    ]),

                // Para la pantalla de Edición (1 solo registro)
                Forms\Components\Section::make('Detalle del Gasto')
                    ->visibleOn('edit')
                    ->schema([
                        Forms\Components\Select::make('categoria')
                            ->label('Categoría')
                            ->options(fn() => \App\Models\CategoriaGasto::where('estado', 'A')
                                ->where(function ($q) {
                                    $user = auth()->user();
                                    if ($user && !$user->esSistemas()) {
                                        $q->where('empresa_id', $user->empresa_id);
                                    }
                                })
                                ->pluck('nombre', 'nombre')
                                ->toArray())
                            ->searchable()
                            ->preload()
                            ->required()
                            ->createOptionForm([
                                Forms\Components\TextInput::make('nombre')
                                    ->label('Nombre de la Nueva Categoría')
                                    ->placeholder('Ej: Muelles, Pintura, Carrocería...')
                                    ->required()
                                    ->maxLength(100),
                            ])
                            ->createOptionUsing(function (array $data): string {
                                $nueva = \App\Models\CategoriaGasto::create([
                                    'empresa_id' => auth()->user()?->empresa_id ?? 1,
                                    'nombre' => trim($data['nombre']),
                                    'estado' => 'A',
                                ]);
                                return $nueva->nombre;
                            }),
                        Forms\Components\TextInput::make('costo')
                            ->label('Costo Total')
                            ->numeric()
                            ->prefix('S/')
                            ->required(),
                        Forms\Components\Textarea::make('descripcion')
                            ->label('Descripción del trabajo realizado')
                            ->columnSpanFull()
                            ->nullable(),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('rowIndex')
                    ->label('#')
                    ->rowIndex(),
                Tables\Columns\TextColumn::make('fecha_gasto')->date('d/m/Y')->label('Fecha')->sortable(),
                Tables\Columns\TextColumn::make('vehiculo.placa')->label('Vehículo')->searchable(),
                Tables\Columns\TextColumn::make('categoria')
                    ->label('Categoría')
                    ->badge()
                    ->color('info'),
                Tables\Columns\TextColumn::make('costo')->money('PEN')->label('Costo'),
                Tables\Columns\TextColumn::make('descripcion')->label('Descripción')->limit(40),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('eliminar_suave')
                    ->label('Eliminar')
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->action(fn(GastoMaestranza $record) => $record->update(['estado' => '*'])),
            ])
            ->bulkActions([
                // Sin borrado masivo físico
            ]);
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
            'index' => Pages\ListGastoMaestranzas::route('/'),
            'create' => Pages\CreateGastoMaestranza::route('/create'),
            'edit' => Pages\EditGastoMaestranza::route('/{record}/edit'),
        ];
    }
}
