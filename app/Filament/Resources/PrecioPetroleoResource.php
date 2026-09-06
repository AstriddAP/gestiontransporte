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

    protected static ?int $navigationSort = 2;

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
                Forms\Components\TextInput::make('precio_por_galon')
                    ->label('Precio por Galón (S/)')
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
            'index' => Pages\ListPrecioPetroleos::route('/'),
            'create' => Pages\CreatePrecioPetroleo::route('/create'),
            'edit' => Pages\EditPrecioPetroleo::route('/{record}/edit'),
        ];
    }
}
