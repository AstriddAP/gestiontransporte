<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PermisoResource\Pages;
use App\Models\Permiso;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class PermisoResource extends Resource
{
    protected static ?string $model = Permiso::class;

    protected static ?string $navigationIcon = 'heroicon-o-shield-check';

    protected static ?string $navigationLabel = 'Permisos';

    protected static ?string $modelLabel = 'Permiso';

    protected static ?string $pluralModelLabel = 'Permisos';

    protected static ?string $navigationGroup = 'Configuración';

    protected static ?int $navigationSort = 4;

    public static function canViewAny(): bool
    {
        return auth()->user()?->esSistemas() ?? false;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make()->schema([
                    Forms\Components\TextInput::make('nombre')
                        ->label('Nombre del Permiso')
                        ->placeholder('Ej. Eliminar Liquidacion, Crear Viaje...')
                        ->required()
                        ->maxLength(100),

                    Forms\Components\TextInput::make('slug')
                        ->label('Slug / Identificador Técnico')
                        ->placeholder('ej. eliminar_liquidacion, crear_viaje')
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->maxLength(50),

                    Forms\Components\Select::make('estado')
                        ->label('Estado')
                        ->options([
                            'A' => 'Activo',
                            'I' => 'Inactivo',
                        ])
                        ->default('A')
                        ->required(),

                    Forms\Components\Select::make('users')
                        ->label('Usuarios con este Permiso Concedido')
                        ->relationship('users', 'name')
                        ->multiple()
                        ->preload()
                        ->searchable()
                        ->helperText('Asigna a qué usuarios se les concede este permiso o acción específica.'),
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
                Tables\Columns\TextColumn::make('nombre')->label('Permiso')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('slug')->label('Slug')->badge()->color('warning'),
                Tables\Columns\TextColumn::make('users_count')
                    ->label('Usuarios con Permiso')
                    ->counts('users')
                    ->badge()
                    ->color('info'),
                Tables\Columns\TextColumn::make('estado')
                    ->label('Estado')
                    ->colors([
                        'success' => 'A',
                        'danger' => 'I',
                    ])
                    ->formatStateUsing(fn($state) => $state === 'A' ? 'Activo' : 'Inactivo'),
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

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPermisos::route('/'),
            'create' => Pages\CreatePermiso::route('/create'),
            'edit' => Pages\EditPermiso::route('/{record}/edit'),
        ];
    }
}
