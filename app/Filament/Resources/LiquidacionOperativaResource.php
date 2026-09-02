<?php

namespace App\Filament\Resources;

use App\Filament\Resources\LiquidacionOperativaResource\Pages;
use App\Filament\Resources\LiquidacionOperativaResource\RelationManagers;
use App\Models\LiquidacionOperativa;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class LiquidacionOperativaResource extends Resource
{
    protected static ?string $model = LiquidacionOperativa::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('vehiculo_id')
                    ->required()
                    ->numeric(),
                Forms\Components\TextInput::make('nombre_periodo')
                    ->required()
                    ->maxLength(255),
                Forms\Components\DatePicker::make('fecha_inicio_corte')
                    ->required(),
                Forms\Components\DatePicker::make('fecha_fin_corte')
                    ->required(),
                Forms\Components\TextInput::make('total_ingresos_vinaza')
                    ->required()
                    ->numeric()
                    ->default(0.00),
                Forms\Components\TextInput::make('total_pago_conductor')
                    ->required()
                    ->numeric()
                    ->default(0.00),
                Forms\Components\TextInput::make('total_costo_petroleo')
                    ->required()
                    ->numeric()
                    ->default(0.00),
                Forms\Components\TextInput::make('total_gastos_maestranza')
                    ->required()
                    ->numeric()
                    ->default(0.00),
                Forms\Components\TextInput::make('utilidad_neta')
                    ->required()
                    ->numeric()
                    ->default(0.00),
                Forms\Components\Textarea::make('notas_recordatorio_rojo')
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('vehiculo_id')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('nombre_periodo')
                    ->searchable(),
                Tables\Columns\TextColumn::make('fecha_inicio_corte')
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('fecha_fin_corte')
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('total_ingresos_vinaza')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('total_pago_conductor')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('total_costo_petroleo')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('total_gastos_maestranza')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('utilidad_neta')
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
            'index' => Pages\ListLiquidacionOperativas::route('/'),
            'create' => Pages\CreateLiquidacionOperativa::route('/create'),
            'edit' => Pages\EditLiquidacionOperativa::route('/{record}/edit'),
        ];
    }
}
