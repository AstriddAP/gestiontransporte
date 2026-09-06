<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ConductorViajeResource\Pages;
use App\Filament\Conductor\Resources\ViajeResource\RelationManagers;
use App\Models\Viaje;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class ConductorViajeResource extends Resource
{
    protected static ?string $model = Viaje::class;

    protected static ?string $navigationIcon = 'heroicon-o-map-pin';

    protected static ?string $navigationLabel = 'Viajes';
    protected static ?string $modelLabel = 'Viaje';

    protected static ?int $navigationSort = 1;

    public static function canViewAny(): bool
    {
        return auth()->user()?->esConductor() ?? false;
    }

    public static function getEloquentQuery(): Builder
    {
        $conductorId = \App\Models\Conductor::where('dni', auth()->user()?->name)->value('id');

        return parent::getEloquentQuery()
            ->where('conductor_id', $conductorId);
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Registrar Nuevo Viaje')
                    ->description('Por favor, toma una foto clara de tu constancia de balanza.')
                    ->schema([
                        Forms\Components\Hidden::make('conductor_id')
                            ->default(fn() => \App\Models\Conductor::where('dni', auth()->user()?->name)->value('id'))
                            ->required(),

                        Forms\Components\FileUpload::make('foto_ticket_path')
                            ->label(fn(string $operation) => $operation === 'create' ? 'Tomar Fotos / Subir Tickets' : 'Cambiar Foto de Ticket')
                            ->image()
                            ->multiple(fn(string $operation) => $operation === 'create')
                            ->directory('tickets-balanza')
                            ->required(fn(string $operation) => $operation === 'create')
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->poll('10s')
            ->defaultPaginationPageOption(15)
            ->columns([
                Tables\Columns\ImageColumn::make('foto_ticket_path')
                    ->label('Foto')
                    ->circular(),
                Tables\Columns\TextColumn::make('fecha_hora_salida')
                    ->label('Fecha del Ticket')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->placeholder('Procesando OCR...'),
                Tables\Columns\TextColumn::make('campo_destino')
                    ->label('Destino')
                    ->placeholder('En espera de IA'),
                Tables\Columns\TextColumn::make('peso_neto_kg')
                    ->label('Peso Neto (kg)')
                    ->numeric(decimalPlaces: 2)
                    ->placeholder('0.00'),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordAction('ver_imagen')
            ->actions([
                Tables\Actions\EditAction::make()
                    ->label('Editar'),
                Tables\Actions\Action::make('ver_imagen')
                    ->label('Ver')
                    ->icon('heroicon-o-eye')
                    ->modalHeading('Foto del Ticket')
                    ->modalContent(fn($record) => new \Illuminate\Support\HtmlString('<img src="' . asset('storage/' . $record->foto_ticket_path) . '" style="width: 100%; border-radius: 8px;">'))
                    ->modalSubmitAction(false)
                    ->modalCancelAction(false),
            ])
            ->bulkActions([]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListConductorViajes::route('/'),
            'create' => Pages\CreateConductorViaje::route('/create'),
            'edit' => Pages\EditConductorViaje::route('/{record}/edit'),
        ];
    }
}
