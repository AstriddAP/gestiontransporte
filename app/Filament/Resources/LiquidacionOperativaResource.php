<?php

namespace App\Filament\Resources;

use App\Filament\Resources\LiquidacionOperativaResource\Pages;
use App\Filament\Resources\LiquidacionOperativaResource\RelationManagers;
use App\Models\LiquidacionOperativa;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class LiquidacionOperativaResource extends Resource
{
    protected static ?string $model = LiquidacionOperativa::class;

    protected static ?string $navigationIcon = 'heroicon-o-calculator';

    protected static ?string $navigationLabel = 'Liquidaciones Operativas';

    protected static ?string $modelLabel = 'Liquidación Operativa';

    protected static ?string $pluralModelLabel = 'Liquidaciones Operativas';

    public static function canViewAny(): bool
    {
        return auth()->user()->conductor === null;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Periodo y Asignación')->schema([
                    Forms\Components\TextInput::make('nombre_periodo')
                        ->label('Nombre del Periodo (Automático)')
                        ->readOnly()
                        ->required()
                        ->columnSpanFull(),
                    Forms\Components\DatePicker::make('fecha_inicio_corte')
                        ->required()
                        ->live(onBlur: true)
                        ->afterStateUpdated(function (Forms\Get $get, Forms\Set $set, ?string $state) {
                            if ($state) {
                                $fin = \Carbon\Carbon::parse($state)->addDays(6)->format('Y-m-d');
                                $set('fecha_fin_corte', $fin);
                            }
                            self::actualizarLiquidacion($get, $set);
                        }),
                    Forms\Components\DatePicker::make('fecha_fin_corte')
                        ->required()
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn (Forms\Get $get, Forms\Set $set) => self::actualizarLiquidacion($get, $set)),
                    Forms\Components\Select::make('conductor_id')
                        ->relationship('conductor', 'nombres_apellidos')
                        ->label('Conductor')
                        ->required()
                        ->live(onBlur: true)
                        ->afterStateUpdated(function (Forms\Get $get, Forms\Set $set, ?string $state) {
                            if ($state) {
                                $conductor = \App\Models\Conductor::find($state);
                                if ($conductor && $conductor->vehiculo_id) {
                                    $set('vehiculo_id', $conductor->vehiculo_id);
                                }
                            }
                            self::actualizarLiquidacion($get, $set);
                        }),
                    Forms\Components\Select::make('vehiculo_id')
                        ->relationship('vehiculo', 'placa')
                        ->label('Vehículo')
                        ->required()
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn (Forms\Get $get, Forms\Set $set) => self::actualizarLiquidacion($get, $set)),
                ])->columns(2),

                Forms\Components\Section::make('Resumen de Viajes y Producción')->schema([
                    Forms\Components\TextInput::make('total_viajes')
                        ->label('Total Viajes')
                        ->numeric()->default(0)->readOnly(),
                    Forms\Components\TextInput::make('viajes_lunes_viernes')
                        ->label('Viajes Lun - Vie (S/ 15 c/u)')
                        ->numeric()->default(0)->readOnly(),
                    Forms\Components\TextInput::make('viajes_sabado_domingo')
                        ->label('Viajes Sáb - Dom (S/ 20 c/u)')
                        ->numeric()->default(0)->readOnly(),
                    Forms\Components\TextInput::make('total_toneladas')
                        ->label('Total Toneladas')
                        ->suffix(' TN')
                        ->numeric()->default(0)->readOnly(),
                ])->columns(4),

                Forms\Components\Section::make('Liquidación de Ingresos (Producción + 6%)')->schema([
                    Forms\Components\TextInput::make('total_ingresos_vinaza_tn')
                        ->label('Ingresos Brutos (TN × Tarifa)')
                        ->numeric()->prefix('S/')->default(0)
                        ->live(onBlur: true)
                        ->afterStateUpdated(function (Forms\Get $get, Forms\Set $set, $state) {
                            $bruto = floatval($state ?? 0);
                            $adicional = round($bruto * 0.06, 2);
                            $final = round($bruto + $adicional, 2);
                            $set('monto_adicional', $adicional);
                            $set('total_ingreso_final', $final);
                            self::recalcularUtilidadNeta($get, $set);
                        }),
                    Forms\Components\TextInput::make('monto_adicional')
                        ->label('Adicional +6% (S/)')
                        ->numeric()->prefix('S/')->default(0)
                        ->live(onBlur: true)
                        ->afterStateUpdated(function (Forms\Get $get, Forms\Set $set, $state) {
                            $bruto = floatval($get('total_ingresos_vinaza_tn') ?? 0);
                            $adicional = floatval($state ?? 0);
                            $set('total_ingreso_final', round($bruto + $adicional, 2));
                            self::recalcularUtilidadNeta($get, $set);
                        }),
                    Forms\Components\TextInput::make('total_ingreso_final')
                        ->label('PAGO FINAL INGRESO (Bruto + 6%)')
                        ->numeric()->prefix('S/')->default(0)
                        ->readOnly()
                        ->extraInputAttributes(['class' => 'font-bold text-success-500']),
                ])->columns(3),

                Forms\Components\Section::make('Gastos Operativos y Viáticos')->schema([
                    Forms\Components\TextInput::make('total_pago_conductor')
                        ->label('Pago a Conductor (S/)')
                        ->numeric()->prefix('S/')->default(0)
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn (Forms\Get $get, Forms\Set $set) => self::recalcularUtilidadNeta($get, $set)),
                    Forms\Components\TextInput::make('dias_viaticos')
                        ->label('Días de Viáticos (S/ 30/día)')
                        ->numeric()->default(7)
                        ->live(onBlur: true)
                        ->afterStateUpdated(function (Forms\Get $get, Forms\Set $set, $state) {
                            $dias = intval($state ?? 0);
                            $set('total_viaticos', round($dias * 30, 2));
                            self::recalcularUtilidadNeta($get, $set);
                        }),
                    Forms\Components\TextInput::make('total_viaticos')
                        ->label('Total Viáticos (S/)')
                        ->numeric()->prefix('S/')->default(210)
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn (Forms\Get $get, Forms\Set $set) => self::recalcularUtilidadNeta($get, $set)),
                    Forms\Components\TextInput::make('total_costo_petroleo')
                        ->label('Gasto Combustible (S/)')
                        ->numeric()->prefix('S/')->default(0)
                        ->live(onBlur: true)
                        ->helperText('Calculado automáticamente. Puedes ajustarlo manualmente si el tanqueo se comparte con otra semana.')
                        ->afterStateUpdated(fn (Forms\Get $get, Forms\Set $set) => self::recalcularUtilidadNeta($get, $set)),
                    Forms\Components\TextInput::make('total_gastos_maestranza')
                        ->label('Gastos Maestranza (S/)')
                        ->numeric()->prefix('S/')->default(0)
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn (Forms\Get $get, Forms\Set $set) => self::recalcularUtilidadNeta($get, $set)),
                    Forms\Components\TextInput::make('utilidad_neta')
                        ->label('SALDO TOTAL / UTILIDAD NETA (S/)')
                        ->numeric()->prefix('S/')->default(0)
                        ->readOnly()
                        ->extraInputAttributes(['class' => 'font-bold text-primary-500']),
                ])->columns(3),

                Forms\Components\Section::make('Notas')->schema([
                    Forms\Components\Textarea::make('notas_recordatorio_rojo')
                        ->label('Observaciones o Retenciones')
                        ->columnSpanFull(),
                ]),
            ]);
    }

    public static function recalcularUtilidadNeta(Forms\Get $get, Forms\Set $set): void
    {
        $ingresoFinal = floatval($get('total_ingreso_final') ?? 0);
        $pagoConductor = floatval($get('total_pago_conductor') ?? 0);
        $gastoCombustible = floatval($get('total_costo_petroleo') ?? 0);
        $gastoMaestranza = floatval($get('total_gastos_maestranza') ?? 0);
        $totalViaticos = floatval($get('total_viaticos') ?? 0);

        $utilidadNeta = $ingresoFinal - ($pagoConductor + $gastoCombustible + $gastoMaestranza + $totalViaticos);
        $set('utilidad_neta', round($utilidadNeta, 2));
    }

    public static function actualizarLiquidacion(Forms\Get $get, Forms\Set $set): void
    {
        $fechaInicio = $get('fecha_inicio_corte');
        $fechaFin = $get('fecha_fin_corte');
        $conductorId = $get('conductor_id');
        $vehiculoId = $get('vehiculo_id');

        if ($fechaInicio && $fechaFin) {
            $set('nombre_periodo', 'Liquidación ' . \Carbon\Carbon::parse($fechaInicio)->format('d/m/Y') . ' al ' . \Carbon\Carbon::parse($fechaFin)->format('d/m/Y'));
        }

        if ($fechaInicio && $fechaFin && $conductorId && $vehiculoId) {
            $viajes = \App\Models\Viaje::where('conductor_id', $conductorId)
                ->whereBetween('fecha_hora_ingreso', [$fechaInicio . ' 00:00:00', $fechaFin . ' 23:59:59'])
                ->get();
            
            $totalViajes = $viajes->count();
            $totalPesoNetoKg = $viajes->sum('peso_neto_kg');
            $totalToneladas = $totalPesoNetoKg / 1000;
            
            // Conteo por día de la semana (Lunes a Viernes vs Sábado y Domingo)
            $viajesLunVie = 0;
            $viajesSabDom = 0;

            foreach ($viajes as $viaje) {
                $fecha = $viaje->fecha_hora_ingreso ? \Carbon\Carbon::parse($viaje->fecha_hora_ingreso) : $viaje->created_at;
                if ($fecha) {
                    $dia = $fecha->dayOfWeek; // 0 = Domingo, 1 = Lunes, ..., 6 = Sábado
                    if (in_array($dia, [1, 2, 3, 4, 5])) {
                        $viajesLunVie++;
                    } elseif (in_array($dia, [0, 6])) {
                        $viajesSabDom++;
                    }
                }
            }

            // Pago al conductor: S/ 15 Lun-Vie, S/ 20 Sáb-Dom
            $pagoConductor = ($viajesLunVie * 15) + ($viajesSabDom * 20);

            // Tarifa por Tonelada de Cartavio (obtenida dinámicamente de la tabla precio_cartavios)
            $tarifaCartavio = \App\Models\PrecioCartavio::where('fecha_inicio_vigencia', '<=', $fechaFin)
                ->where(function ($q) use ($fechaInicio) {
                    $q->whereNull('fecha_fin_vigencia')
                      ->orWhere('fecha_fin_vigencia', '>=', $fechaInicio);
                })
                ->latest('fecha_inicio_vigencia')
                ->value('precio_por_tonelada')
                ?? \App\Models\PrecioCartavio::latest('fecha_inicio_vigencia')->value('precio_por_tonelada')
                ?? 0;

            $ingresosBrutos = $totalToneladas * (float) $tarifaCartavio;
            $montoAdicional = round($ingresosBrutos * 0.06, 2); // 6% adicional
            $totalIngresoFinal = round($ingresosBrutos + $montoAdicional, 2);

            // Viáticos (S/ 30 por día - por defecto 7 días)
            $diasViaticos = $get('dias_viaticos') ? intval($get('dias_viaticos')) : 7;
            $totalViaticos = round($diasViaticos * 30, 2);

            // Recalcular prorrateo para asegurar números exactos al milímetro
            app(\App\Services\ProrrateoCombustibleService::class)->recalcularPorConductor($conductorId);
            
            // Recargar viajes con sus costos de combustible asignados por viaje (Kardex)
            $viajes = \App\Models\Viaje::where('conductor_id', $conductorId)
                ->whereBetween('fecha_hora_ingreso', [$fechaInicio . ' 00:00:00', $fechaFin . ' 23:59:59'])
                ->get();

            // Gasto de Combustible: Suma del costo de combustible asignado a cada viaje del periodo
            $gastoCombustible = $viajes->sum('costo_combustible_asignado');

            // Gastos de Maestranza del periodo
            $gastoMaestranza = \App\Models\GastoMaestranza::where('vehiculo_id', $vehiculoId)
                ->whereBetween('fecha_gasto', [$fechaInicio, $fechaFin])
                ->sum('costo_total_soles');

            $utilidadNeta = $totalIngresoFinal - ($pagoConductor + $gastoCombustible + $gastoMaestranza + $totalViaticos);
            
            $set('total_viajes', $totalViajes);
            $set('viajes_lunes_viernes', $viajesLunVie);
            $set('viajes_sabado_domingo', $viajesSabDom);
            $set('total_toneladas', round($totalToneladas, 3));
            $set('total_ingresos_vinaza_tn', round($ingresosBrutos, 2));
            $set('monto_adicional', $montoAdicional);
            $set('total_ingreso_final', $totalIngresoFinal);
            $set('dias_viaticos', $diasViaticos);
            $set('total_viaticos', $totalViaticos);
            $set('total_pago_conductor', round($pagoConductor, 2));
            $set('total_costo_petroleo', round($gastoCombustible, 2));
            $set('total_gastos_maestranza', round($gastoMaestranza, 2));
            $set('utilidad_neta', round($utilidadNeta, 2));
        }
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('nombre_periodo')->searchable(),
                Tables\Columns\TextColumn::make('vehiculo.placa')->label('Placa'),
                Tables\Columns\TextColumn::make('total_viajes')->label('Viajes'),
                Tables\Columns\TextColumn::make('total_toneladas')->label('Total Toneladas')->suffix(' TN')->numeric(decimalPlaces: 2),
                Tables\Columns\TextColumn::make('total_ingreso_final')->money('PEN')->label('Ingreso Final (+6%)'),
                Tables\Columns\TextColumn::make('total_viaticos')->money('PEN')->label('Viáticos'),
                Tables\Columns\TextColumn::make('total_costo_petroleo')->money('PEN')->label('Combustible'),
                Tables\Columns\TextColumn::make('utilidad_neta')->money('PEN')->label('Saldo / Utilidad Neta')->sortable(),
            ])
            ->actions([Tables\Actions\EditAction::make()])
            ->bulkActions([Tables\Actions\DeleteBulkAction::make()]);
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
            'index' => Pages\ListLiquidacionOperativas::route('/'),
            'create' => Pages\CreateLiquidacionOperativa::route('/create'),
            'edit' => Pages\EditLiquidacionOperativa::route('/{record}/edit'),
        ];
    }
}
