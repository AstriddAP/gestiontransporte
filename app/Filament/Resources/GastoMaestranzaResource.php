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

    public static function canViewAny(): bool
    {
        return ! (auth()->user()?->esConductor() ?? false);
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Registro de Mantenimiento')->schema([
                    Forms\Components\Select::make('vehiculo_id')
                        ->relationship('vehiculo', 'placa')
                        ->label('Vehículo (Tracto)')
                        ->required(),
                    Forms\Components\DatePicker::make('fecha_gasto')
                        ->default(now())
                        ->required(),
                    Forms\Components\Select::make('categoria')
                        ->options([
                            'Mecánica' => 'Mecánica',
                            'Llantas' => 'Llantas',
                            'Eléctrico' => 'Eléctrico',
                            'Filtros/Aceite' => 'Filtros y Aceite',
                            'Otros' => 'Otros',
                        ])
                        ->required(),
                    Forms\Components\TextInput::make('costo_total_soles')
                        ->numeric()
                        ->prefix('S/')
                        ->required(),
                    Forms\Components\Textarea::make('descripcion_historial')
                        ->label('Descripción del trabajo realizado')
                        ->columnSpanFull()
                        ->required(),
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
                Tables\Columns\TextColumn::make('fecha_gasto')->date('d/m/Y')->sortable(),
                Tables\Columns\TextColumn::make('vehiculo.placa')->label('Vehículo'),
                Tables\Columns\TextColumn::make('categoria')->colors(['primary']),
                Tables\Columns\TextColumn::make('costo_total_soles')->money('PEN')->label('Costo'),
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
            'index' => Pages\ListGastoMaestranzas::route('/'),
            'create' => Pages\CreateGastoMaestranza::route('/create'),
            'edit' => Pages\EditGastoMaestranza::route('/{record}/edit'),
        ];
    }
}
