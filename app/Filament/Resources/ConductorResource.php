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

    protected static ?int $navigationSort = 3;

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function canViewAny(): bool
    {
        $user = \Filament\Facades\Filament::auth()->user();
        if (!$user) return false;
        if ($user->esConductor()) return false;
        return $user->esSistemas() || $user->tieneModulo('conductores');
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['empresa', 'user', 'vehiculo']);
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
                    ->label('Documento de Identidad')
                    ->required()
                    ->maxLength(20)
                    ->unique(ignoreRecord: true),
                Forms\Components\TextInput::make('nombres')
                    ->label('Nombres')
                    ->required()
                    ->maxLength(100),
                Forms\Components\TextInput::make('apellidos')
                    ->label('Apellidos')
                    ->required()
                    ->maxLength(100),
                Forms\Components\Select::make('vehiculo_id')
                    ->label('Vehículo Asignado')
                    ->relationship('vehiculo', 'placa', function (Builder $query) {
                        $user = \Filament\Facades\Filament::auth()->user();
                        if ($user && !$user->esSistemas()) {
                            $query->where('empresa_id', $user->empresa_id);
                        }
                    })
                    ->searchable()
                    ->preload()
                    ->nullable(),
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
                Tables\Columns\TextColumn::make('vehiculo.placa')
                    ->label('Vehículo Asignado')
                    ->badge()
                    ->color('info')
                    ->placeholder('Sin vehículo')
                    ->searchable(),
                Tables\Columns\IconColumn::make('tiene_acceso')
                    ->label('Acceso App')
                    ->boolean()
                    ->state(fn(Conductor $record) => !is_null($record->user_id) && $record->user?->estado === 'A')
                    ->trueIcon('heroicon-s-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->trueColor('success')
                    ->falseColor('gray'),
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
                Tables\Actions\Action::make('dar_acceso')
                    ->label('Dar Acceso')
                    ->icon('heroicon-o-key')
                    ->color('success')
                    ->visible(fn(Conductor $record) => (\Filament\Facades\Filament::auth()->user()?->esSistemas() || \Filament\Facades\Filament::auth()->user()?->esGerencia()) && (is_null($record->user_id) || $record->user?->estado !== 'A'))
                    ->modalHeading(fn(Conductor $record) => "Habilitar acceso para {$record->nombres_apellidos}")
                    ->modalDescription('Define el nombre de usuario y la contraseña para que el conductor ingrese a la aplicación.')
                    ->modalSubmitActionLabel('Crear / Activar Acceso')
                    ->form([
                        Forms\Components\TextInput::make('username')
                            ->label('Nombre de usuario (Login)')
                            ->default(function (Conductor $record) {
                                if ($record->user?->name) {
                                    return $record->user->name;
                                }
                                $primerNombre = explode(' ', trim($record->nombres))[0] ?? $record->dni;
                                return strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $primerNombre));
                            })
                            ->required()
                            ->maxLength(50)
                            ->helperText('Con este identificador iniciará sesión en el sistema.'),
                        Forms\Components\TextInput::make('password')
                            ->label('Contraseña')
                            ->password()
                            ->revealable()
                            ->default(function (Conductor $record) {
                                if ($record->user?->password_visible && !str_starts_with($record->user->password_visible, '$2y$')) {
                                    return $record->user->password_visible;
                                }
                                $primerNombre = explode(' ', trim($record->nombres))[0] ?? $record->dni;
                                return strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $primerNombre));
                            })
                            ->required()
                            ->helperText('Contraseña de acceso para el conductor (usa el ícono del ojo para verla).'),
                    ])
                    ->action(function (Conductor $record, array $data) {
                        $username = trim($data['username']);
                        $password = trim($data['password']);

                        // Obtener el ID del rol conductor por slug o fallback
                        $rolConductor = \App\Models\Rol::where('slug', \App\Models\Rol::CONDUCTOR)->first();
                        $rolId = $rolConductor ? $rolConductor->id : 3;

                        // Si ya tiene un usuario vinculado, actualizarlo
                        if ($record->user_id && $record->user) {
                            $user = $record->user;
                        } else {
                            // Buscar si existe un usuario con ese nombre o crear uno nuevo
                            $user = User::withoutGlobalScope('no_eliminados')->firstOrNew(['name' => $username]);
                        }

                        $user->name = $username;
                        $user->empresa_id = $record->empresa_id;
                        $user->rol_id = $rolId;
                        $user->email = $user->email ?: ($record->dni . '@gestiontransporte.com');
                        $user->password = $password; // Mutator de User genera hash y guarda password_visible
                        $user->estado = 'A';
                        $user->save();

                        // Asignar el user_id al conductor
                        $record->update(['user_id' => $user->id]);

                        \Filament\Notifications\Notification::make()
                            ->title('Acceso Habilitado Exitosamente')
                            ->body("Usuario: {$username} | Contraseña: {$password}")
                            ->success()
                            ->duration(8000)
                            ->send();
                    }),

                Tables\Actions\Action::make('revocar_acceso')
                    ->label('Revocar Acceso')
                    ->icon('heroicon-o-lock-closed')
                    ->color('warning')
                    ->visible(fn(Conductor $record) => (\Filament\Facades\Filament::auth()->user()?->esSistemas() || \Filament\Facades\Filament::auth()->user()?->esGerencia()) && !is_null($record->user_id) && $record->user?->estado === 'A')
                    ->requiresConfirmation()
                    ->modalHeading('¿Revocar acceso al conductor?')
                    ->modalDescription('El usuario pasará a estado Inactivo (I) y no podrá ingresar al sistema.')
                    ->action(function (Conductor $record) {
                        if ($record->user) {
                            $record->user->update(['estado' => 'I']);
                        }

                        \Filament\Notifications\Notification::make()
                            ->title('Acceso Revocado')
                            ->body("El acceso al sistema para {$record->nombres_apellidos} ha sido revocado.")
                            ->warning()
                            ->send();
                    }),

                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('eliminar_suave')
                    ->label('Eliminar')
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn() => \Filament\Facades\Filament::auth()->user()?->tienePermiso('conductores.eliminar') ?? false)
                    ->action(fn(Conductor $record) => $record->update(['estado' => '*'])),
            ])
            ->recordUrl(null);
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
