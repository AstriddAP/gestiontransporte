<?php

namespace App\Filament\Resources;

use App\Filament\Resources\RolResource\Pages;
use App\Filament\Resources\RolResource\RelationManagers;
use App\Models\Rol;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class RolResource extends Resource
{
    protected static ?string $model = Rol::class;

    protected static ?string $navigationIcon = 'heroicon-o-identification';

    protected static ?string $navigationLabel = 'Roles y Cargos';

    protected static ?string $modelLabel = 'Rol';

    protected static ?string $pluralModelLabel = 'Roles';

    protected static ?string $navigationGroup = 'Configuración';

    protected static ?int $navigationSort = 3;

    public static function canViewAny(): bool
    {
        return auth()->user()?->esSistemas() ?? false;
    }

    public static function canDelete($record): bool
    {
        // Proteger roles fundamentales del sistema
        return !in_array($record->slug, [Rol::SISTEMAS, Rol::GERENCIA, Rol::CONDUCTOR]);
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Información del Rol')
                    ->description('Datos básicos para la identificación del cargo dentro de la empresa.')
                    ->schema([
                        Forms\Components\TextInput::make('nombre')
                            ->label('Nombre del Cargo / Rol')
                            ->placeholder('Ej. Gerencia, Operaciones, Asistente Contable...')
                            ->required()
                            ->maxLength(100),

                        Forms\Components\TextInput::make('slug')
                            ->label('Identificador Técnico (Slug)')
                            ->placeholder('ej. operaciones, contabilidad')
                            ->helperText('Identificador único en minúsculas sin espacios.')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(50)
                            ->disabled(fn(?Rol $record) => $record && in_array($record->slug, [Rol::SISTEMAS, Rol::GERENCIA, Rol::CONDUCTOR])),

                        Forms\Components\Select::make('estado')
                            ->label('Estado')
                            ->options([
                                'A' => 'Activo',
                                'I' => 'Inactivo',
                            ])
                            ->default('A')
                            ->required(),
                    ])->columns(3),

                Forms\Components\Section::make('Permisos Asociados al Rol')
                    ->description('Selecciona los permisos que tendrán automáticamente todos los usuarios que pertenezcan a este rol.')
                    ->schema([
                        Forms\Components\CheckboxList::make('permisos')
                            ->relationship('permisos', 'nombre')
                            ->columns(3)
                            ->gridDirection('row')
                            ->bulkToggleable()
                            ->helperText('Marca las acciones a las que este rol tendrá acceso.'),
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
                Tables\Columns\TextColumn::make('nombre')
                    ->label('Nombre del Rol')
                    ->searchable()
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('slug')
                    ->label('Slug')
                    ->badge()
                    ->color('info'),
                Tables\Columns\TextColumn::make('permisos_count')
                    ->counts('permisos')
                    ->label('Permisos Asignados')
                    ->badge()
                    ->color('success'),
                Tables\Columns\TextColumn::make('users_count')
                    ->counts('users')
                    ->label('Usuarios')
                    ->badge()
                    ->color('gray'),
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
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                //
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
            'index' => Pages\ListRols::route('/'),
            'create' => Pages\CreateRol::route('/create'),
            'edit' => Pages\EditRol::route('/{record}/edit'),
        ];
    }
}
