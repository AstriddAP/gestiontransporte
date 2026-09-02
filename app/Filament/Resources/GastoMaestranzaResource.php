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

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('vehiculo_id')
                    ->required()
                    ->numeric(),
                Forms\Components\DatePicker::make('fecha_gasto')
                    ->required(),
                Forms\Components\TextInput::make('categoria')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('descripcion_historial')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('costo_total')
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
                Tables\Columns\TextColumn::make('fecha_gasto')
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('categoria')
                    ->searchable(),
                Tables\Columns\TextColumn::make('descripcion_historial')
                    ->searchable(),
                Tables\Columns\TextColumn::make('costo_total')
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
            'index' => Pages\ListGastoMaestranzas::route('/'),
            'create' => Pages\CreateGastoMaestranza::route('/create'),
            'edit' => Pages\EditGastoMaestranza::route('/{record}/edit'),
        ];
    }
}
