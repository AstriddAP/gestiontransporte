<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PrecioPetroleoResource\Pages;
use App\Filament\Resources\PrecioPetroleoResource\RelationManagers;
use App\Models\PrecioPetroleo;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class PrecioPetroleoResource extends Resource
{
    protected static ?string $model = PrecioPetroleo::class;

    protected static ?string $navigationIcon = 'heroicon-o-funnel';

    protected static ?string $navigationLabel = 'Precio Petróleo';

    protected static ?string $modelLabel = 'Precio Petróleo';

    protected static ?string $navigationGroup = 'Configuración';

    protected static ?int $navigationSort = 6;

    public static function canViewAny(): bool
    {
        $user = auth()->user();
        return $user?->esSistemas() || $user?->esGerencia();
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        $user = auth()->user();
        $query = parent::getEloquentQuery();

        if ($user && ! $user->esSistemas()) {
            $query->where('empresa_id', $user->empresa_id);
        }

        return $query;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('empresa_id')
                    ->label('Empresa')
                    ->relationship('empresa', 'razon_social')
                    ->required()
                    ->searchable()
                    ->preload()
                    ->default(fn() => auth()->user()?->empresa_id ?? 1)
                    ->visible(fn() => auth()->user()?->esSistemas() ?? false),

                Forms\Components\Hidden::make('empresa_id')
                    ->default(fn() => auth()->user()?->empresa_id)
                    ->visible(fn() => ! (auth()->user()?->esSistemas() ?? false)),

                Forms\Components\TextInput::make('precio_por_galon')
                    ->label('Precio por Galón (S/)')
                    ->numeric()
                    ->prefix('S/')
                    ->required(),

                Forms\Components\DatePicker::make('fecha_inicio_vigencia')
                    ->label('Fecha Inicio Vigencia')
                    ->default(now())
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('rowIndex')
                    ->label('#')
                    ->rowIndex(),
                Tables\Columns\TextColumn::make('empresa.razon_social')
                    ->label('Empresa')
                    ->badge()
                    ->color('primary')
                    ->searchable()
                    ->sortable()
                    ->visible(fn() => auth()->user()?->esSistemas() ?? false),
                Tables\Columns\TextColumn::make('precio_por_galon')
                    ->label('Precio / Galón')
                    ->money('PEN')
                    ->sortable(),
                Tables\Columns\TextColumn::make('fecha_inicio_vigencia')
                    ->label('Inicio Vigencia')
                    ->date('d/m/Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('fecha_fin_vigencia')
                    ->label('Estado / Fin')
                    ->formatStateUsing(fn($state) => $state ? \Carbon\Carbon::parse($state)->format('d/m/Y') : 'Actual (Vigente)')
                    ->badge()
                    ->color(fn($state) => $state ? 'gray' : 'success'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('empresa_id')
                    ->label('Filtrar por Empresa')
                    ->relationship('empresa', 'razon_social')
                    ->searchable()
                    ->preload()
                    ->visible(fn() => auth()->user()?->esSistemas() ?? false),
            ])
            ->actions([
                // Los precios son registros históricos inmutables: no se permite editar ni eliminar
            ])
            ->bulkActions([
                // No se permiten acciones masivas de eliminación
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
            'index' => Pages\ListPrecioPetroleos::route('/'),
            'create' => Pages\CreatePrecioPetroleo::route('/create'),
        ];
    }
}
