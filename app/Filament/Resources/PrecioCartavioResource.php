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

    protected static ?int $navigationSort = 1;

    public static function canViewAny(): bool
    {
        $user = auth()->user();
        if (!$user || $user->esConductor()) return false;
        return $user->esSistemas() || $user->tieneModulo('tarifas');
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
                Forms\Components\DatePicker::make('fecha_fin_vigencia')
                    ->label('Fecha Fin (Dejar vacío si es el precio actual)')
                    ->nullable(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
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
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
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
            'index' => Pages\ListPrecioCartavios::route('/'),
            'create' => Pages\CreatePrecioCartavio::route('/create'),
            'edit' => Pages\EditPrecioCartavio::route('/{record}/edit'),
        ];
    }
}
