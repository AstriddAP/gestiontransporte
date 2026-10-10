<?php

namespace App\Filament\Widgets;

use App\Models\Vehiculo;
use App\Services\MetricasProduccionService;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\Widget;

class ResumenSemanasWidget extends Widget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 4;

    protected int | string | array $columnSpan = 'full';

    protected static string $view = 'filament.widgets.resumen-semanas';

    public function getViewData(): array
    {
        $service = app(MetricasProduccionService::class);

        $vehiculoId = !empty($this->filters['vehiculo_id']) ? (int) $this->filters['vehiculo_id'] : null;
        $fechaDesde = !empty($this->filters['fecha_desde']) ? $this->filters['fecha_desde'] : null;
        $fechaHasta = !empty($this->filters['fecha_hasta']) ? $this->filters['fecha_hasta'] : null;

        $semanas = $service->obtenerDesgloseSemanal($vehiculoId, $fechaDesde, $fechaHasta);
        $resumen = $service->obtenerResumen($vehiculoId, $fechaDesde, $fechaHasta);

        $vehiculo = $vehiculoId ? Vehiculo::with('conductor')->find($vehiculoId) : null;

        return [
            'semanas' => $semanas,
            'totales' => $resumen,
            'vehiculo' => $vehiculo,
        ];
    }
}
