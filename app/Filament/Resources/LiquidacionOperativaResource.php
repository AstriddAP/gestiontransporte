<?php

namespace App\Filament\Resources;

use App\Models\User;
use App\Models\Conductor;
use App\Filament\Resources\LiquidacionOperativaResource\Pages;
use App\Models\LiquidacionOperativa;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class LiquidacionOperativaResource extends Resource
{
    protected static ?string $model = LiquidacionOperativa::class;

    protected static ?string $navigationIcon = 'heroicon-o-calculator';

    protected static ?string $navigationLabel = 'Liquidaciones Operativas';

    protected static ?string $modelLabel = 'Liquidación Operativa';

    protected static ?string $pluralModelLabel = 'Liquidaciones Operativas';

    protected static ?int $navigationSort = 7;

    public static function canViewAny(): bool
    {
        $user = \Filament\Facades\Filament::auth()->user();
        if (!$user) return false;
        if ($user->esConductor()) return false;
        return $user->esSistemas() || $user->tieneModulo('liquidaciones');
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->tienePermiso('liquidaciones.crear') ?? false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()
            ->with(['empresa', 'vehiculo', 'conductor']);

        $user = \Filament\Facades\Filament::auth()->user();
        if ($user && !$user->esSistemas()) {
            $query->where('empresa_id', $user->empresa_id);
        }

        return $query;
    }

    public static function form(Form $form): Form
    {
        $user = \Filament\Facades\Filament::auth()->user();

        return $form
            ->schema([
                Forms\Components\Section::make('Periodo y Asignación')->schema([
                    Forms\Components\Select::make('empresa_id')
                        ->label('Empresa')
                        ->relationship('empresa', 'razon_social')
                        ->default(fn() => \Filament\Facades\Filament::auth()->user()?->empresa_id)
                        ->visible(fn() => \Filament\Facades\Filament::auth()->user()?->esSistemas())
                        ->required(),
                    Forms\Components\TextInput::make('correlativo')
                        ->label('Código Correlativo')
                        ->readOnly()
                        ->placeholder('Se genera automáticamente al guardar (Ej: LEN-2026-09-0001)'),
                    Forms\Components\TextInput::make('nombre_periodo')
                        ->label('Nombre del Periodo (Automático)')
                        ->readOnly()
                        ->required()
                        ->columnSpanFull(),
                    Forms\Components\DatePicker::make('fecha_inicio_corte')
                        ->required()
                        ->live()
                        ->afterStateUpdated(function (Forms\Get $get, Forms\Set $set, ?string $state) {
                            if ($state) {
                                $fin = \Carbon\Carbon::parse($state)->addDays(6)->format('Y-m-d');
                                $set('fecha_fin_corte', $fin);
                            }
                            self::actualizarLiquidacion($get, $set);
                        }),
                    Forms\Components\DatePicker::make('fecha_fin_corte')
                        ->required()
                        ->live()
                        ->afterStateUpdated(fn(Forms\Get $get, Forms\Set $set) => self::actualizarLiquidacion($get, $set)),
                    Forms\Components\Select::make('conductor_id')
                        ->relationship('conductor', 'nombres', function (Builder $query) use ($user) {
                            if ($user && !$user->esSistemas()) {
                                $query->where('empresa_id', $user->empresa_id);
                            }
                        })
                        ->getOptionLabelFromRecordUsing(fn(Conductor $record) => "{$record->nombres} {$record->apellidos}")
                        ->searchable(['nombres', 'apellidos', 'dni'])
                        ->preload()
                        ->label('Conductor')
                        ->required()
                        ->live()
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
                        ->relationship('vehiculo', 'placa', function (Builder $query) use ($user) {
                            if ($user && !$user->esSistemas()) {
                                $query->where('empresa_id', $user->empresa_id);
                            }
                        })
                        ->label('Vehículo')
                        ->preload()
                        ->required()
                        ->live()
                        ->afterStateUpdated(fn(Forms\Get $get, Forms\Set $set) => self::actualizarLiquidacion($get, $set)),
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
                            $ingresos = floatval($state ?? 0);
                            $adicional = round($ingresos * 0.06, 2);
                            $set('monto_adicional', $adicional);
                            $set('total_ingreso_final', round($ingresos + $adicional, 2));
                        }),
                    Forms\Components\TextInput::make('monto_adicional')
                        ->label('Adicional (+6%)')
                        ->numeric()->prefix('S/')->default(0)->readOnly(),
                    Forms\Components\TextInput::make('total_ingreso_final')
                        ->label('Total Ingreso Final')
                        ->numeric()->prefix('S/')->default(0)->readOnly(),
                ])->columns(3),

                Forms\Components\Section::make('Costos y Egresos Operativos')->schema([
                    Forms\Components\TextInput::make('total_pago_conductor')
                        ->label('Pago Conductor')
                        ->numeric()->prefix('S/')->default(0)->readOnly(),
                    Forms\Components\TextInput::make('total_costo_petroleo')
                        ->label('Gasto Petróleo / Combustible')
                        ->numeric()->prefix('S/')->default(0)->readOnly()
                        ->helperText('Suma los galones abastecidos en el periodo y los valúa según el precio vigente.'),
                    Forms\Components\TextInput::make('total_gastos_maestranza')
                        ->label('Gastos Maestranza / Mantenimiento')
                        ->numeric()->prefix('S/')->default(0)->readOnly(),
                    Forms\Components\TextInput::make('dias_viaticos')
                        ->label('Días Viáticos')
                        ->numeric()->default(7)
                        ->live(onBlur: true)
                        ->afterStateUpdated(function (Forms\Get $get, Forms\Set $set, $state) {
                            $dias = intval($state ?? 7);
                            $set('total_viaticos', round($dias * 30, 2));
                        }),
                    Forms\Components\TextInput::make('total_viaticos')
                        ->label('Total Viáticos (S/ 30/día)')
                        ->numeric()->prefix('S/')->default(210)->readOnly(),
                ])->columns(3),

                Forms\Components\Section::make('Resultado Final')->schema([
                    Forms\Components\TextInput::make('utilidad_neta')
                        ->label('Saldo / Utilidad Neta')
                        ->numeric()->prefix('S/')->default(0)->readOnly(),
                    Forms\Components\Select::make('estado')
                        ->label('Estado de Liquidación')
                        ->options([
                            'B' => 'Borrador (Abierta a cambios)',
                            'C' => 'Cerrada / Aprobada (Con candado)',
                        ])
                        ->default('B')
                        ->required()
                        ->helperText('Al colocar "Cerrada", se bloquearán los viajes y gastos asociados contra ediciones.'),
                    Forms\Components\Textarea::make('notas_recordatorio_rojo')
                        ->label('Observaciones / Notas')
                        ->columnSpanFull(),
                ])->columns(2),
            ]);
    }

    public static function actualizarLiquidacion(Forms\Get $get, Forms\Set $set): void
    {
        $fechaInicio = $get('fecha_inicio_corte');
        $fechaFin = $get('fecha_fin_corte');
        $conductorId = $get('conductor_id');
        $vehiculoId = $get('vehiculo_id');

        if ($fechaInicio && $fechaFin) {
            $carbonInicio = \Carbon\Carbon::parse($fechaInicio);
            $carbonFin = \Carbon\Carbon::parse($fechaFin);
            $set('nombre_periodo', 'SEMANA DEL ' . $carbonInicio->format('d/m/Y') . ' AL ' . $carbonFin->format('d/m/Y'));
        }

        if ($fechaInicio && $fechaFin && $conductorId && $vehiculoId) {
            $viajes = \App\Models\Viaje::where('conductor_id', $conductorId)
                ->whereBetween('fecha_hora_salida', [$fechaInicio . ' 00:00:00', $fechaFin . ' 23:59:59'])
                ->get();

            $totalViajes = $viajes->count();
            $totalToneladas = $viajes->sum('peso_neto_kg') / 1000;

            $viajesLunVie = 0;
            $viajesSabDom = 0;

            foreach ($viajes as $viaje) {
                if ($viaje->fecha_hora_salida) {
                    $fecha = \Carbon\Carbon::parse($viaje->fecha_hora_salida);
                    $dia = $fecha->dayOfWeek;
                    if (in_array($dia, [1, 2, 3, 4, 5])) {
                        $viajesLunVie++;
                    } elseif (in_array($dia, [0, 6])) {
                        $viajesSabDom++;
                    }
                }
            }

            $pagoConductor = ($viajesLunVie * 15) + ($viajesSabDom * 20);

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
            $montoAdicional = round($ingresosBrutos * 0.06, 2);
            $totalIngresoFinal = round($ingresosBrutos + $montoAdicional, 2);

            $diasViaticos = $get('dias_viaticos') ? intval($get('dias_viaticos')) : 7;
            $totalViaticos = round($diasViaticos * 30, 2);

            // Prorrateo de combustible por bloques de galones (Sistema por intervalos con agrupamiento)
            // El servicio agrupa abastecimientos a ≤3 días de diferencia y los trata como un solo
            // bloque, igual a como el operador lo anota en el cuaderno (ej: 20+40 = 60 gal).
            // Luego distribuye el costo entre los viajes de cada intervalo.
            app(\App\Services\ProrrateoCombustibleService::class)->recalcularPorConductor($conductorId);

            $gastoCombustible = \App\Models\Viaje::where('conductor_id', $conductorId)
                ->whereBetween('fecha_hora_salida', [$fechaInicio . ' 00:00:00', $fechaFin . ' 23:59:59'])
                ->sum('costo_combustible_asignado') ?? 0;

            $gastoMaestranza = \App\Models\GastoMaestranza::where('vehiculo_id', $vehiculoId)
                ->whereBetween('fecha_gasto', [$fechaInicio, $fechaFin])
                ->sum('costo');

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
                Tables\Columns\TextColumn::make('rowIndex')
                    ->label('#')
                    ->rowIndex(),
                Tables\Columns\TextColumn::make('correlativo')
                    ->label('Correlativo')
                    ->badge()
                    ->color('primary')
                    ->searchable(),
                Tables\Columns\TextColumn::make('empresa.prefijo_codigo')
                    ->label('Empresa')
                    ->badge()
                    ->color('info')
                    ->visible(fn() => \Filament\Facades\Filament::auth()->user()?->esSistemas()),
                Tables\Columns\TextColumn::make('nombre_periodo')->label('Periodo')->searchable(),
                Tables\Columns\TextColumn::make('vehiculo.placa')->label('Placa'),
                Tables\Columns\TextColumn::make('total_viajes')->label('Viajes'),
                Tables\Columns\TextColumn::make('total_toneladas')->label('Total Toneladas')->suffix(' TN')->numeric(decimalPlaces: 2),
                Tables\Columns\TextColumn::make('total_ingreso_final')->money('PEN')->label('Ingreso Final (+6%)'),
                Tables\Columns\TextColumn::make('utilidad_neta')->money('PEN')->label('Saldo / Utilidad Neta')->sortable(),
                Tables\Columns\TextColumn::make('estado')
                    ->label('Estado')
                    ->formatStateUsing(fn(string $state): string => match ($state) {
                        'B' => 'Borrador (Abierta)',
                        'C' => 'Cerrada (Bloqueada)',
                        default => $state,
                    })
                    ->colors([
                        'warning' => 'B',
                        'success' => 'C',
                    ]),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('empresa_id')
                    ->label('Filtrar por Empresa')
                    ->relationship('empresa', 'razon_social')
                    ->visible(fn() => \Filament\Facades\Filament::auth()->user()?->esSistemas()),
                Tables\Filters\SelectFilter::make('estado')
                    ->options([
                        'B' => 'Borrador',
                        'C' => 'Cerrada',
                    ]),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->hidden(fn(LiquidacionOperativa $record) => $record->estaBloqueada()),
                Tables\Actions\Action::make('cerrar_liquidacion')
                    ->label('Cerrar')
                    ->icon('heroicon-s-lock-closed')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('¿Cerrar y Bloquear Liquidación?')
                    ->modalDescription('Una vez cerrada, los viajes y gastos vinculados quedarán protegidos con candado contra alteraciones.')
                    ->visible(fn(LiquidacionOperativa $record) => !$record->estaBloqueada() && (\Filament\Facades\Filament::auth()->user()?->tienePermiso('liquidaciones.cerrar') ?? false))
                    ->action(function (LiquidacionOperativa $record) {
                        $record->update(['estado' => 'C']);
                        // Asociar liquidacion_id a los viajes de ese periodo
                        \App\Models\Viaje::where('conductor_id', $record->conductor_id)
                            ->whereBetween('fecha_hora_salida', [$record->fecha_inicio_corte . ' 00:00:00', $record->fecha_fin_corte . ' 23:59:59'])
                            ->update(['liquidacion_id' => $record->id]);
                    }),
                Tables\Actions\Action::make('reabrir_liquidacion')
                    ->label('Reabrir')
                    ->icon('heroicon-s-lock-open')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalHeading('¿Reabrir Liquidación?')
                    ->modalDescription('Se desbloqueará la edición de viajes y gastos para realizar ajustes.')
                    ->visible(fn(LiquidacionOperativa $record) => $record->estaBloqueada() && (\Filament\Facades\Filament::auth()->user()?->tienePermiso('liquidaciones.cerrar') ?? false))
                    ->action(function (LiquidacionOperativa $record) {
                        $record->update(['estado' => 'B']);
                    }),
                Tables\Actions\Action::make('eliminar_suave')
                    ->label('Eliminar')
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->hidden(fn(LiquidacionOperativa $record) => $record->estaBloqueada() || !(\Filament\Facades\Filament::auth()->user()?->tienePermiso('liquidaciones.eliminar') ?? false))
                    ->action(function (LiquidacionOperativa $record) {
                        $record->update(['estado' => '*']);
                    }),
            ])
            ->bulkActions([]);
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
