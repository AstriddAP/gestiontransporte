<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UserResource\Pages;
use App\Models\Empresa;
use App\Models\Modulo;
use App\Models\Permiso;
use App\Models\Rol;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';

    protected static ?string $navigationLabel = 'Usuarios';

    protected static ?string $modelLabel = 'Usuario';

    protected static ?string $pluralModelLabel = 'Usuarios';

    protected static ?string $navigationGroup = 'Configuración';

    protected static ?int $navigationSort = 2;

    public static function canViewAny(): bool
    {
        return auth()->user()?->esSistemas() ?? false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }


    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Datos Principales')->schema([
                    Forms\Components\Select::make('empresa_id')
                        ->label('Empresa Perteneciente')
                        ->relationship('empresa', 'razon_social')
                        ->searchable()
                        ->preload()
                        ->required(),
                    Forms\Components\Select::make('rol_id')
                        ->label('Rol / Cargo')
                        ->relationship('rol', 'nombre')
                        ->required(),
                    Forms\Components\TextInput::make('name')
                        ->label('Usuario / Username')
                        ->required()
                        ->unique(ignoreRecord: true),
                    Forms\Components\TextInput::make('email')
                        ->label('Correo Electrónico')
                        ->email()
                        ->required()
                        ->unique(ignoreRecord: true),
                    Forms\Components\TextInput::make('password')
                        ->label('Contraseña')
                        ->password()
                        ->dehydrated(fn($state) => filled($state))
                        ->required(fn(string $context): bool => $context === 'create')
                        ->helperText('Al cambiarla, se actualizará la clave de acceso y la clave visible para auditoría.'),
                    Forms\Components\Select::make('estado')
                        ->label('Estado')
                        ->options([
                            'A' => 'Activo',
                            'I' => 'Inactivo',
                        ])
                        ->default('A')
                        ->required(),
                ])->columns(2),

                Forms\Components\Section::make('Módulos Habilitados')
                    ->description('Selecciona qué módulos del menú lateral puede visualizar este usuario.')
                    ->schema([
                        Forms\Components\CheckboxList::make('modulos')
                            ->relationship('modulos', 'nombre')
                            ->columns(3)
                            ->gridDirection('row'),
                    ]),

                Forms\Components\Section::make('Permisos de Acción')
                    ->description('Acciones específicas que el usuario tiene autorización para realizar.')
                    ->schema([
                        Forms\Components\CheckboxList::make('permisos')
                            ->relationship('permisos', 'nombre')
                            ->columns(2)
                            ->gridDirection('row'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('rowIndex')
                    ->label('#')
                    ->rowIndex(),
                Tables\Columns\TextColumn::make('name')->label('Usuario')->searchable(),
                Tables\Columns\TextColumn::make('empresa.razon_social')->label('Empresa')->searchable()->limit(30),
                Tables\Columns\TextColumn::make('rol.nombre')->label('Rol'),
                Tables\Columns\TextColumn::make('password_visible')
                    ->label('Clave Visible (Admin)')
                    ->copyable()
                    ->badge()
                    ->color('warning'),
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
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('eliminar_suave')
                    ->label('Eliminar')
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('¿Eliminar usuario?')
                    ->modalDescription('El usuario pasará a estado (*) y no podrá ingresar al sistema.')
                    ->action(fn(User $record) => $record->update(['estado' => '*'])),
            ])
            ->bulkActions([
                // Sin borrado masivo físico
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }
}
