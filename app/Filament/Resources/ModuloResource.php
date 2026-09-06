<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ModuloResource\Pages;
use App\Models\Modulo;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ModuloResource extends Resource
{
    protected static ?string $model = Modulo::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $navigationLabel = 'Módulos';

    protected static ?string $modelLabel = 'Módulo';

    protected static ?string $pluralModelLabel = 'Módulos';

    protected static ?string $navigationGroup = 'Configuración';

    protected static ?int $navigationSort = 3;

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
                        ->label('Nombre del Módulo')
                        ->placeholder('Ej. Facturación, Reportes...')
                        ->required()
                        ->maxLength(100),

                    Forms\Components\TextInput::make('slug')
                        ->label('Slug / Identificador Técnico')
                        ->placeholder('ej. facturacion, reportes')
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
                        ->label('Usuarios con Acceso a este Módulo')
                        ->relationship('users', 'name')
                        ->multiple()
                        ->preload()
                        ->searchable()
                        ->helperText('Asigna qué usuarios tendrán visible este módulo.'),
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
                Tables\Columns\TextColumn::make('nombre')->label('Módulo')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('slug')->label('Slug')->badge()->color('gray'),
                Tables\Columns\TextColumn::make('users_count')
                    ->label('Usuarios Asignados')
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
            'index' => Pages\ListModulos::route('/'),
            'create' => Pages\CreateModulo::route('/create'),
            'edit' => Pages\EditModulo::route('/{record}/edit'),
        ];
    }
}
