<?php

namespace App\Filament\Resources;

use App\Models\User;

use App\Filament\Resources\VehiculoResource\Pages;
use App\Models\Vehiculo;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class VehiculoResource extends Resource
{
    protected static ?string $model = Vehiculo::class;

    protected static ?string $navigationIcon = 'heroicon-o-truck';

    protected static ?string $navigationLabel = 'Vehículos';

    protected static ?string $modelLabel = 'Vehículo';

    protected static ?string $pluralModelLabel = 'Vehículos';

    public static function canViewAny(): bool
    {
        $user = \Filament\Facades\Filament::auth()->user();
        if (!$user) return false;
        if ($user->esConductor()) return false;
        return $user->esSistemas() || $user->tieneModulo('vehiculos');
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['empresa', 'cisterna']);
        $user = \Filament\Facades\Filament::auth()->user();
        if ($user && !$user->esSistemas()) {
            $query->where('empresa_id', $user->empresa_id);
        }
        return $query;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('empresa_id')
                    ->label('Empresa')
                    ->relationship('empresa', 'razon_social')
                    ->default(fn() => \Filament\Facades\Filament::auth()->user()?->empresa_id)
                    ->visible(fn() => \Filament\Facades\Filament::auth()->user()?->esSistemas())
                    ->required(),
                Forms\Components\TextInput::make('placa')
                    ->label('Placa (Tracto)')
                    ->required()
                    ->maxLength(10)
                    ->unique(ignoreRecord: true),
                Forms\Components\Select::make('cisterna_id')
                    ->label('Cisterna Enganchada / Asignada')
                    ->relationship('cisterna', 'placa', function (Builder $query) {
                        $user = \Filament\Facades\Filament::auth()->user();
                        if ($user && !$user->esSistemas()) {
                            $query->where('empresa_id', $user->empresa_id);
                        }
                    })
                    ->searchable()
                    ->preload()
                    ->nullable()
                    ->helperText('Opcional: Selecciona la cisterna que lleva enganchada este tractocamión.'),
                Forms\Components\TextInput::make('marca')
                    ->label('Marca')
                    ->maxLength(50),
                Forms\Components\TextInput::make('modelo')
                    ->label('Modelo')
                    ->maxLength(50),
                Forms\Components\TextInput::make('anio_fabricacion')
                    ->label('Año Fabricación')
                    ->numeric(),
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
                Tables\Columns\TextColumn::make('empresa.prefijo_codigo')
                    ->label('Empresa')
                    ->badge()
                    ->color('primary')
                    ->visible(fn() => \Filament\Facades\Filament::auth()->user()?->esSistemas()),
                Tables\Columns\TextColumn::make('placa')->label('Placa Tracto')->searchable(),
                Tables\Columns\TextColumn::make('cisterna.placa')
                    ->label('Cisterna Enganchada')
                    ->badge()
                    ->color('info')
                    ->placeholder('Sin cisterna')
                    ->searchable(),
                Tables\Columns\TextColumn::make('marca')->label('Marca')->searchable(),
                Tables\Columns\TextColumn::make('modelo')->label('Modelo')->searchable(),
                Tables\Columns\TextColumn::make('estado')
                    ->label('Estado')
                    ->formatStateUsing(fn(string $state): string => match ($state) {
                        'A' => 'Activo',
                        'I' => 'Inactivo',
                        default => $state,
                    })
                    ->colors([
                        'success' => 'A',
                        'danger' => 'I',
                    ]),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('empresa_id')
                    ->label('Filtrar por Empresa')
                    ->relationship('empresa', 'razon_social')
                    ->visible(fn() => \Filament\Facades\Filament::auth()->user()?->esSistemas()),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('eliminar_suave')
                    ->label('Eliminar')
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn() => \Filament\Facades\Filament::auth()->user()?->tienePermiso('vehiculos.eliminar') ?? false)
                    ->action(fn(Vehiculo $record) => $record->update(['estado' => '*'])),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListVehiculos::route('/'),
            'create' => Pages\CreateVehiculo::route('/create'),
            'edit' => Pages\EditVehiculo::route('/{record}/edit'),
        ];
    }
}
