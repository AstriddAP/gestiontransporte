<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CisternaResource\Pages;
use App\Filament\Resources\CisternaResource\RelationManagers;
use App\Models\Cisterna;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class CisternaResource extends Resource
{
    protected static ?string $model = Cisterna::class;

    protected static ?string $navigationIcon = 'heroicon-o-archive-box';

    protected static ?string $navigationLabel = 'Cisternas';

    protected static ?string $modelLabel = 'Cisterna';

    protected static ?string $pluralModelLabel = 'Cisternas';

    public static function canViewAny(): bool
    {
        return ! (auth()->user()?->esConductor() ?? false);
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('vehiculo_id')
                    ->relationship('vehiculo', 'placa')
                    ->label('Tracto Asignado')
                    ->required(),
                Forms\Components\TextInput::make('placa')
                    ->label('Placa de la Cisterna')
                    ->required()
                    ->maxLength(255),
                Forms\Components\Select::make('estado_operativo')
                    ->options([
                        'Activo' => 'Activo',
                        'Inactivo' => 'Inactivo',
                    ])
                    ->default('Activo')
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
                Tables\Columns\TextColumn::make('vehiculo.placa')->label('Tracto')->searchable(),
                Tables\Columns\TextColumn::make('placa')->label('Cisterna')->searchable(),
                Tables\Columns\TextColumn::make('estado_operativo'),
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
            'index' => Pages\ListCisternas::route('/'),
            'create' => Pages\CreateCisterna::route('/create'),
            'edit' => Pages\EditCisterna::route('/{record}/edit'),
        ];
    }
}
