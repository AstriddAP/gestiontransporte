<?php

namespace App\Filament\Resources;

use App\Models\User;

use App\Filament\Resources\ConductorResource\Pages;
use App\Models\Conductor;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ConductorResource extends Resource
{
    protected static ?string $model = Conductor::class;

    protected static ?string $navigationIcon = 'heroicon-o-user-group';

    protected static ?string $navigationLabel = 'Conductores';

    protected static ?string $modelLabel = 'Conductor';

    protected static ?string $pluralModelLabel = 'Conductores';

    public static function canViewAny(): bool
    {
        $user = \Filament\Facades\Filament::auth()->user();
        if (!$user) return false;
        if ($user->esConductor()) return false;
        return $user->esSistemas() || $user->tieneModulo('conductores');
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['empresa', 'user']);
        $user = \Filament\Facades\Filament::auth()->user();
        if ($user && !$user->esSistemas()) {
            $query->where('empresa_id', $user->empresa_id);
        }
        return $query;
    }

    public static function form(Form $form): Form
    {
        $user = \Filament\Facades\Filament::auth()->user();

        return $form
            ->schema([
                Forms\Components\Select::make('empresa_id')
                    ->label('Empresa')
                    ->relationship('empresa', 'razon_social')
                    ->default(fn() => \Filament\Facades\Filament::auth()->user()?->empresa_id)
                    ->visible(fn() => \Filament\Facades\Filament::auth()->user()?->esSistemas())
                    ->required(),
                Forms\Components\TextInput::make('dni')
                    ->label('DNI')
                    ->required()
                    ->length(8)
                    ->unique(ignoreRecord: true),
                Forms\Components\TextInput::make('nombres')
                    ->label('Nombres')
                    ->required()
                    ->maxLength(100),
                Forms\Components\TextInput::make('apellidos')
                    ->label('Apellidos')
                    ->required()
                    ->maxLength(100),
                Forms\Components\TextInput::make('telefono')
                    ->label('Teléfono')
                    ->tel()
                    ->maxLength(20),
                Forms\Components\TextInput::make('numero_licencia')
                    ->label('N° Licencia de Conducir')
                    ->maxLength(20),
                Forms\Components\TextInput::make('categoria_licencia')
                    ->label('Categoría de Licencia')
                    ->maxLength(10),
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
                Tables\Columns\TextColumn::make('dni')->label('DNI')->searchable(),
                Tables\Columns\TextColumn::make('nombres')->label('Nombres')->searchable(),
                Tables\Columns\TextColumn::make('apellidos')->label('Apellidos')->searchable(),
                Tables\Columns\TextColumn::make('telefono')->label('Teléfono'),
                Tables\Columns\TextColumn::make('numero_licencia')->label('Licencia'),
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
                    ->action(fn(Conductor $record) => $record->update(['estado' => '*'])),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListConductors::route('/'),
            'create' => Pages\CreateConductor::route('/create'),
            'edit' => Pages\EditConductor::route('/{record}/edit'),
        ];
    }
}
