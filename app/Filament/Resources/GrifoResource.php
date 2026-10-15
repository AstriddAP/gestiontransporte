<?php

namespace App\Filament\Resources;

use App\Filament\Resources\GrifoResource\Pages;
use App\Models\Grifo;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class GrifoResource extends Resource
{
    protected static ?string $model = Grifo::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-storefront';

    protected static ?string $navigationLabel = 'Grifos / Puntos de Carga';

    protected static ?string $modelLabel = 'Grifo';

    protected static ?string $pluralModelLabel = 'Grifos';

    protected static ?string $navigationGroup = 'Configuración';

    protected static ?int $navigationSort = 7;

    public static function canViewAny(): bool
    {
        $user = auth()->user();
        if (!$user) return false;
        if ($user->esSistemas()) return true;

        return $user->esGerencia() && $user->tienePermiso('abastecimientos.gestionar_grifo_precio');
    }

    public static function getEloquentQuery(): Builder
    {
        $user = auth()->user();
        $query = parent::getEloquentQuery();

        if ($user && !$user->esSistemas()) {
            $query->where('empresa_id', $user->empresa_id);
        }

        return $query;
    }

    public static function form(Form $form): Form
    {
        $user = auth()->user();

        return $form
            ->schema([
                Forms\Components\Select::make('empresa_id')
                    ->label('Empresa')
                    ->relationship('empresa', 'razon_social')
                    ->required()
                    ->searchable()
                    ->preload()
                    ->default(fn() => $user?->empresa_id ?? 1)
                    ->visible(fn() => $user?->esSistemas() ?? false),

                Forms\Components\Hidden::make('empresa_id')
                    ->default(fn() => $user?->empresa_id)
                    ->visible(fn() => !($user?->esSistemas() ?? false)),

                Forms\Components\TextInput::make('nombre')
                    ->label('Nombre del Grifo / Lugar')
                    ->placeholder('Ej: Grifo Cartavio, Grifo Casa Grande, Grifo Trujillo')
                    ->required()
                    ->maxLength(255),

                Forms\Components\TextInput::make('precio_referencial')
                    ->label('Precio Referencial por Galón (S/)')
                    ->placeholder('Opcional (ej: 25.40)')
                    ->numeric()
                    ->prefix('S/')
                    ->helperText('Si se ingresa, este precio se precargará automáticamente al seleccionar el grifo.'),

                Forms\Components\Select::make('estado')
                    ->label('Estado')
                    ->options([
                        'A' => 'Activo',
                        'I' => 'Inactivo',
                    ])
                    ->default('A')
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
                    ->visible(fn() => auth()->user()?->esSistemas() ?? false),
                Tables\Columns\TextColumn::make('nombre')
                    ->label('Grifo / Lugar')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('precio_referencial')
                    ->label('Precio Referencial')
                    ->money('PEN')
                    ->placeholder('Sin precio fijo')
                    ->sortable(),
                Tables\Columns\TextColumn::make('estado')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn(string $state): string => match ($state) {
                        'A' => 'Activo',
                        'I' => 'Inactivo',
                        default => $state,
                    })
                    ->color(fn(string $state): string => match ($state) {
                        'A' => 'success',
                        'I' => 'danger',
                        default => 'gray',
                    }),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()
                    ->label('Eliminar'),
            ])
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListGrifos::route('/'),
            'create' => Pages\CreateGrifo::route('/create'),
            'edit' => Pages\EditGrifo::route('/{record}/edit'),
        ];
    }
}
