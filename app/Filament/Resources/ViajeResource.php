<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ViajeResource\Pages;
use App\Filament\Resources\ViajeResource\RelationManagers;
use App\Models\Viaje;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class ViajeResource extends Resource
{
    protected static ?string $model = Viaje::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('vehiculo_id')
                    ->required()
                    ->numeric(),
                Forms\Components\TextInput::make('conductor_id')
                    ->required()
                    ->numeric(),
                Forms\Components\TextInput::make('liquidacion_operativa_id')
                    ->numeric(),
                Forms\Components\DatePicker::make('fecha_viaje')
                    ->required(),
                Forms\Components\TextInput::make('peso_vacio_tara')
                    ->numeric(),
                Forms\Components\TextInput::make('peso_lleno_bruto')
                    ->numeric(),
                Forms\Components\TextInput::make('peso_neto')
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
                Tables\Columns\TextColumn::make('conductor_id')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('liquidacion_operativa_id')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('fecha_viaje')
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('peso_vacio_tara')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('peso_lleno_bruto')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('peso_neto')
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
            'index' => Pages\ListViajes::route('/'),
            'create' => Pages\CreateViaje::route('/create'),
            'edit' => Pages\EditViaje::route('/{record}/edit'),
        ];
    }
}
