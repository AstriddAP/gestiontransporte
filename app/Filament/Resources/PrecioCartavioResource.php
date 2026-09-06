<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PrecioCartavioResource\Pages;
use App\Filament\Resources\PrecioCartavioResource\RelationManagers;
use App\Models\PrecioCartavio;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class PrecioCartavioResource extends Resource
{
    protected static ?string $model = PrecioCartavio::class;

    protected static ?string $navigationIcon = 'heroicon-o-currency-dollar';

    protected static ?string $navigationLabel = 'Precio Cartavio';

    protected static ?string $modelLabel = 'Precio Cartavio';

    protected static ?string $navigationGroup = 'Configuración';

    protected static ?int $navigationSort = 5;

    public static function canViewAny(): bool
    {
        return auth()->user()?->esSistemas() ?? false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('precio_por_tonelada')
                    ->label('Precio por Tonelada (S/)')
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
                Tables\Columns\TextColumn::make('precio_por_tonelada')
                    ->label('Precio / TN')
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
                //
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
            'index' => Pages\ListPrecioCartavios::route('/'),
            'create' => Pages\CreatePrecioCartavio::route('/create'),
        ];
    }
}
