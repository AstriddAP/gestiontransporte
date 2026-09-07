<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CisternaResource\Pages;
use App\Filament\Resources\CisternaResource\RelationManagers;
use App\Models\Cisterna;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class CisternaResource extends Resource
{
    protected static ?string $model = Cisterna::class;

    protected static ?string $navigationIcon = 'heroicon-o-archive-box';

    protected static ?string $navigationLabel = 'Cisternas';

    protected static ?string $modelLabel = 'Cisterna';

    protected static ?string $pluralModelLabel = 'Cisternas';

    public static function canViewAny(): bool
    {
        return ! (auth()->user()?->esConductor() ?? false);
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('empresa_id')
                    ->label('Empresa')
                    ->relationship('empresa', 'razon_social')
                    ->default(fn() => auth()->user()?->empresa_id)
                    ->visible(fn() => auth()->user()?->esSistemas())
                    ->required(),
                Forms\Components\Select::make('vehiculo_id')
                    ->label('Vehículo / Tracto Asignado')
                    ->relationship('vehiculo', 'placa', function (Builder $query) {
                        $user = auth()->user();
                        if ($user && !$user->esSistemas()) {
                            $query->where('empresa_id', $user->empresa_id);
                        }
                    })
                    ->searchable()
                    ->preload()
                    ->nullable()
                    ->helperText('Opcional: Selecciona el tractocamión asignado a esta cisterna.'),
                Forms\Components\TextInput::make('placa')
                    ->label('Placa de la Cisterna')
                    ->required()
                    ->maxLength(10)
                    ->unique(ignoreRecord: true),
                Forms\Components\TextInput::make('marca')
                    ->label('Marca')
                    ->maxLength(50),
                Forms\Components\TextInput::make('capacidad_galones')
                    ->label('Capacidad (Galones)')
                    ->numeric(),
                Forms\Components\TextInput::make('compartimentos')
                    ->label('N° Compartimentos')
                    ->numeric()
                    ->default(1)
                    ->required(),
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
                    ->visible(fn() => auth()->user()?->esSistemas()),
                Tables\Columns\TextColumn::make('placa')->label('Placa Cisterna')->searchable(),
                Tables\Columns\TextColumn::make('vehiculo.placa')
                    ->label('Tracto Asignado')
                    ->badge()
                    ->color('info')
                    ->placeholder('Sin asignar')
                    ->searchable(),
                Tables\Columns\TextColumn::make('marca')->label('Marca')->searchable(),
                Tables\Columns\TextColumn::make('capacidad_galones')->label('Capacidad (Gls)')->numeric(),
                Tables\Columns\TextColumn::make('compartimentos')->label('Compartimentos'),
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
                Tables\Actions\Action::make('eliminar_suave')
                    ->label('Eliminar')
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->action(fn(Cisterna $record) => $record->update(['estado' => '*'])),
            ])
            ->bulkActions([
                // Sin borrado masivo físico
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
            'index' => Pages\ListCisternas::route('/'),
            'create' => Pages\CreateCisterna::route('/create'),
            'edit' => Pages\EditCisterna::route('/{record}/edit'),
        ];
    }
}
