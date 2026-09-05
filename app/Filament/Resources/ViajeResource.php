<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ViajeResource\Pages;
use App\Filament\Resources\ViajeResource\RelationManagers;
use App\Models\Viaje;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class ViajeResource extends Resource
{
    protected static ?string $model = Viaje::class;

    protected static ?string $navigationIcon = 'heroicon-o-map-pin';

    protected static ?string $navigationLabel = 'Viajes';

    protected static ?string $modelLabel = 'Viaje';

    protected static ?string $pluralModelLabel = 'Viajes';

    public static function canViewAny(): bool
    {
        return auth()->user()->conductor === null;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Group::make()->schema([
                    Forms\Components\Section::make('Datos del Viaje y Conductor')->schema([
                        Forms\Components\Select::make('conductor_id')
                            ->relationship('conductor', 'nombres_apellidos')
                            ->label('Conductor (Hereda Vehículo)')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Forms\Components\TextInput::make('campo_destino')
                            ->label('Campo / Destino')
                            ->placeholder('Ej: Moncada 1')
                            ->maxLength(255),
                    ])->columns(2),

                    Forms\Components\Section::make('Pesos y Fechas (Balanza)')->schema([
                        Forms\Components\DateTimePicker::make('fecha_hora_ingreso')
                            ->label('Fecha/Hora Ingreso')
                            ->seconds(false),
                        Forms\Components\TextInput::make('peso_ingreso_kg')
                            ->label('Peso Ingreso / Tara (kg)')
                            ->numeric()
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (Forms\Get $get, Forms\Set $set) => static::calcularPesoNeto($get, $set)),

                        Forms\Components\DateTimePicker::make('fecha_hora_salida')
                            ->label('Fecha/Hora Salida')
                            ->seconds(false),
                        Forms\Components\TextInput::make('peso_salida_kg')
                            ->label('Peso Salida / Bruto (kg)')
                            ->numeric()
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (Forms\Get $get, Forms\Set $set) => static::calcularPesoNeto($get, $set)),

                        Forms\Components\TextInput::make('peso_neto_kg')
                            ->label('Peso Neto (kg)')
                            ->numeric()
                            ->helperText('Se calcula automáticamente (Bruto - Tara) o puedes ingresarlo directamente.'),
                    ])->columns(2),
                ])->columnSpan(['lg' => 2]),

                Forms\Components\Group::make()->schema([
                    Forms\Components\Section::make('Foto del Ticket')->schema([
                        Forms\Components\FileUpload::make('foto_ticket_path')
                            ->label('Foto del Ticket (Opcional)')
                            ->image()
                            ->directory('tickets-balanza')
                            ->imagePreviewHeight('280')
                            ->openable()
                            ->downloadable()
                            ->nullable()
                            ->helperText('Si no dispones del ticket físico, puedes dejar este campo vacío e ingresar los datos manualmente.'),
                    ]),
                ])->columnSpan(['lg' => 1]),
            ])->columns(3);
    }

    // Función auxiliar para calcular el peso neto en vivo
    public static function calcularPesoNeto(Forms\Get $get, Forms\Set $set): void
    {
        $bruto = floatval($get('peso_salida_kg') ?? 0);
        $tara = floatval($get('peso_ingreso_kg') ?? 0);

        if ($bruto > 0 && $tara > 0) {
            $set('peso_neto_kg', round($bruto - $tara, 3));
        }
    }

    public static function table(Table $table): Table
    {
        return $table
            ->poll('3s')
            ->columns([
                Tables\Columns\TextColumn::make('conductor.nombres_apellidos')
                    ->label('Conductor')
                    ->searchable(),
                Tables\Columns\TextColumn::make('campo_destino')
                    ->label('Destino')
                    ->searchable(),
                Tables\Columns\TextColumn::make('fecha_hora_salida')
                    ->label('Fecha Salida')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
                Tables\Columns\TextColumn::make('peso_neto_kg')
                    ->label('Peso Neto (kg)')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('costo_combustible_asignado')
                    ->label('Combustible (S/)')
                    ->money('PEN')
                    ->sortable(),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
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
            'index' => Pages\ListViajes::route('/'),
            'create' => Pages\CreateViaje::route('/create'),
            'edit' => Pages\EditViaje::route('/{record}/edit'),
        ];
    }
}
