<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AbastecimientoPetroleoResource\Pages;
use App\Filament\Resources\AbastecimientoPetroleoResource\RelationManagers;
use App\Models\AbastecimientoPetroleo;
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

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('vehiculo_id')
                    ->required()
                    ->numeric(),
                Forms\Components\DateTimePicker::make('fecha_hora_abastecimiento')
                    ->required(),
                Forms\Components\TextInput::make('cantidad_galones')
                    ->required()
                    ->numeric(),
                Forms\Components\TextInput::make('costo_total_soles')
                    ->required()
                    ->numeric(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('vehiculo_id')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('fecha_hora_abastecimiento')
                    ->dateTime()
                    ->sortable(),
                Tables\Columns\TextColumn::make('cantidad_galones')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('costo_total_soles')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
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
            'index' => Pages\ListAbastecimientoPetroleos::route('/'),
            'create' => Pages\CreateAbastecimientoPetroleo::route('/create'),
            'edit' => Pages\EditAbastecimientoPetroleo::route('/{record}/edit'),
        ];
    }
}
