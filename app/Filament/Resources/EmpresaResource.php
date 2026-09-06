<?php

namespace App\Filament\Resources;

use App\Filament\Resources\EmpresaResource\Pages;
use App\Models\Empresa;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class EmpresaResource extends Resource
{
    protected static ?string $model = Empresa::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-office';

    protected static ?string $navigationLabel = 'Empresas';

    protected static ?string $modelLabel = 'Empresa';

    protected static ?string $pluralModelLabel = 'Empresas';

    protected static ?string $navigationGroup = 'Configuración';

    protected static ?int $navigationSort = 1;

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
                Forms\Components\Section::make()->schema([
                    Forms\Components\TextInput::make('ruc')
                        ->label('RUC')
                        ->required()
                        ->length(11)
                        ->unique(ignoreRecord: true),
                    Forms\Components\TextInput::make('razon_social')
                        ->label('Razón Social')
                        ->required()
                        ->maxLength(255),
                    Forms\Components\TextInput::make('prefijo_codigo')
                        ->label('Prefijo Correlativo (Ej: LEN, PCH, MIN)')
                        ->required()
                        ->maxLength(5)
                        ->unique(ignoreRecord: true),
                    Forms\Components\Select::make('estado')
                        ->label('Estado')
                        ->options([
                            'A' => 'Activo',
                            'I' => 'Inactivo',
                        ])
                        ->default('A')
                        ->required(),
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
                Tables\Columns\TextColumn::make('ruc')->label('RUC')->searchable(),
                Tables\Columns\TextColumn::make('razon_social')->label('Razón Social')->searchable(),
                Tables\Columns\TextColumn::make('prefijo_codigo')->label('Prefijo')->badge()->color('primary'),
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
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListEmpresas::route('/'),
            'create' => Pages\CreateEmpresa::route('/create'),
            'edit' => Pages\EditEmpresa::route('/{record}/edit'),
        ];
    }
}
