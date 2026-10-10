<?php

namespace App\Filament\Widgets;

use App\Models\Vehiculo;
use App\Services\MetricasProduccionService;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Database\Eloquent\Builder;

class ResumenVehiculosTable extends BaseWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 4;

    protected int | string | array $columnSpan = 'full';

    protected array $metricasCache = [];

    protected function getMetricas(?string $fechaDesde, ?string $fechaHasta): array
    {
        $cacheKey = ($fechaDesde ?? 'all') . '_' . ($fechaHasta ?? 'all');
        if (!isset($this->metricasCache[$cacheKey])) {
            $service = app(MetricasProduccionService::class);
            $ranking = $service->obtenerRankingVehiculos($fechaDesde, $fechaHasta);
            $this->metricasCache[$cacheKey] = $ranking->keyBy('id')->toArray();
        }

        return $this->metricasCache[$cacheKey];
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(function () {
                $vehiculoId = !empty($this->filters['vehiculo_id']) ? (int) $this->filters['vehiculo_id'] : null;
                return $vehiculoId 
                    ? 'Detalle y Rendimiento del Carro Seleccionado' 
                    : 'Tabla Comparativa de Producción e Inversión por Carro';
            })
            ->description('Muestra la relación entre lo producido (ingresos por flete) y la inversión (combustible, maestranza y pago a conductor).')
            ->query(function () {
                $query = Vehiculo::query()->with(['conductor', 'empresa']);

                $user = auth()->user();
                if ($user && !$user->esSistemas() && $user->empresa_id) {
                    $query->where('empresa_id', $user->empresa_id);
                }

                $vehiculoId = !empty($this->filters['vehiculo_id']) ? (int) $this->filters['vehiculo_id'] : null;
                if ($vehiculoId) {
                    $query->where('id', $vehiculoId);
                }

                return $query;
            })
            ->columns([
                Tables\Columns\TextColumn::make('placa')
                    ->label('Placa Carro')
                    ->badge()
                    ->color('primary')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('conductor.nombres_apellidos')
                    ->label('Conductor Asignado')
                    ->default('Sin conductor')
                    ->searchable(),

                Tables\Columns\TextColumn::make('viajes_count')
                    ->label('Viajes')
                    ->alignCenter()
                    ->state(function (Vehiculo $record) {
                        $m = $this->getMetricas($this->filters['fecha_desde'] ?? null, $this->filters['fecha_hasta'] ?? null);
                        return $m[$record->id]['viajes'] ?? 0;
                    })
                    ->sortable(query: function (Builder $query, string $direction) {
                        return $query->withCount('viajes')->orderBy('viajes_count', $direction);
                    }),

                Tables\Columns\TextColumn::make('toneladas')
                    ->label('Total TN')
                    ->alignRight()
                    ->state(function (Vehiculo $record) {
                        $m = $this->getMetricas($this->filters['fecha_desde'] ?? null, $this->filters['fecha_hasta'] ?? null);
                        return number_format($m[$record->id]['toneladas'] ?? 0, 2) . ' TN';
                    }),

                Tables\Columns\TextColumn::make('produccion')
                    ->label('Producción (S/)')
                    ->alignRight()
                    ->state(function (Vehiculo $record) {
                        $m = $this->getMetricas($this->filters['fecha_desde'] ?? null, $this->filters['fecha_hasta'] ?? null);
                        return 'S/ ' . number_format($m[$record->id]['produccion'] ?? 0, 2);
                    })
                    ->color('success')
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('gasto_combustible')
                    ->label('Petróleo (S/)')
                    ->alignRight()
                    ->state(function (Vehiculo $record) {
                        $m = $this->getMetricas($this->filters['fecha_desde'] ?? null, $this->filters['fecha_hasta'] ?? null);
                        return 'S/ ' . number_format($m[$record->id]['gasto_combustible'] ?? 0, 2);
                    })
                    ->color('warning'),

                Tables\Columns\TextColumn::make('gasto_maestranza')
                    ->label('Maestranza (S/)')
                    ->alignRight()
                    ->state(function (Vehiculo $record) {
                        $m = $this->getMetricas($this->filters['fecha_desde'] ?? null, $this->filters['fecha_hasta'] ?? null);
                        return 'S/ ' . number_format($m[$record->id]['gasto_maestranza'] ?? 0, 2);
                    })
                    ->color('danger'),

                Tables\Columns\TextColumn::make('inversion')
                    ->label('Total Inversión (S/)')
                    ->alignRight()
                    ->state(function (Vehiculo $record) {
                        $m = $this->getMetricas($this->filters['fecha_desde'] ?? null, $this->filters['fecha_hasta'] ?? null);
                        return 'S/ ' . number_format($m[$record->id]['inversion'] ?? 0, 2);
                    })
                    ->color('danger')
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('utilidad')
                    ->label('Saldo Neto (S/)')
                    ->alignRight()
                    ->state(function (Vehiculo $record) {
                        $m = $this->getMetricas($this->filters['fecha_desde'] ?? null, $this->filters['fecha_hasta'] ?? null);
                        return 'S/ ' . number_format($m[$record->id]['utilidad'] ?? 0, 2);
                    })
                    ->color(function (Vehiculo $record) {
                        $m = $this->getMetricas($this->filters['fecha_desde'] ?? null, $this->filters['fecha_hasta'] ?? null);
                        return ($m[$record->id]['utilidad'] ?? 0) >= 0 ? 'success' : 'danger';
                    })
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('margen')
                    ->label('Rentabilidad')
                    ->alignCenter()
                    ->badge()
                    ->state(function (Vehiculo $record) {
                        $m = $this->getMetricas($this->filters['fecha_desde'] ?? null, $this->filters['fecha_hasta'] ?? null);
                        return ($m[$record->id]['margen'] ?? 0) . '%';
                    })
                    ->color(function (Vehiculo $record) {
                        $m = $this->getMetricas($this->filters['fecha_desde'] ?? null, $this->filters['fecha_hasta'] ?? null);
                        $margen = $m[$record->id]['margen'] ?? 0;
                        if ($margen >= 40) return 'success';
                        if ($margen >= 15) return 'warning';
                        if ($margen > 0) return 'info';
                        return 'gray';
                    }),
            ])
            ->paginated([10, 25, 50]);
    }
}
