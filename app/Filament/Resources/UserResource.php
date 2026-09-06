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

    protected static ?string $navigationLabel = 'Usuarios y Permisos';

    protected static ?string $modelLabel = 'Usuario';

    protected static ?string $pluralModelLabel = 'Usuarios';

    protected static ?string $navigationGroup = 'Administración';

    protected static ?int $navigationSort = 2;

    public static function canViewAny(): bool
    {
        return \Filament\Facades\Filament::((/** @var User|null */ auth()->user())?->esSistemas() ?? false);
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

                Forms\Components\Section::make('Acceso a Módulos (Vistas / Pantallas)')->schema([
                    Forms\Components\CheckboxList::make('modulos')
                        ->relationship('modulos', 'nombre')
                        ->columns(3)
                        ->helperText('Selecciona los módulos que este usuario podrá visualizar en el menú lateral.'),
                ]),

                Forms\Components\Section::make('Permisos Granulares (Acciones / Botones)')->schema([
                    Forms\Components\CheckboxList::make('permisos')
                        ->relationship('permisos', 'nombre')
                        ->columns(3)
                        ->helperText('Selecciona las acciones permitidas (crear, editar, eliminar, cerrar liquidaciones).'),
                ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')->sortable(),
                Tables\Columns\TextColumn::make('name')->label('Usuario')->searchable(),
                Tables\Columns\TextColumn::make('empresa.razon_social')->label('Empresa')->searchable()->limit(30),
                Tables\Columns\BadgeColumn::make('rol.nombre')->label('Rol')->color('info'),
                Tables\Columns\TextColumn::make('password_visible')
                    ->label('Clave Visible (Admin)')
                    ->copyable()
                    ->badge()
                    ->color('warning'),
                Tables\Columns\BadgeColumn::make('estado')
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
