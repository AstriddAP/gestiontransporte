<?php

namespace App\Filament\Widgets;

use App\Services\MetricasProduccionService;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

class DesgloseInversionChart extends ChartWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 3;

    protected int | string | array $columnSpan = [
        'default' => 3,
        'xl' => 1,
    ];

    public function getHeading(): string
    {
        return 'Composición de Inversión';
    }

    protected function getData(): array
    {
        $service = app(MetricasProduccionService::class);

        $vehiculoId = !empty($this->filters['vehiculo_id']) ? (int) $this->filters['vehiculo_id'] : null;
        $fechaDesde = !empty($this->filters['fecha_desde']) ? $this->filters['fecha_desde'] : null;
        $fechaHasta = !empty($this->filters['fecha_hasta']) ? $this->filters['fecha_hasta'] : null;

        $desglose = $service->obtenerDesgloseInversion($vehiculoId, $fechaDesde, $fechaHasta);

        return [
            'datasets' => [
                [
                    'label' => 'Monto (S/)',
                    'data' => $desglose['data'],
                    'backgroundColor' => [
                        '#f59e0b', // Amber - Combustible
                        '#ef4444', // Red - Maestranza
                        '#06b6d4', // Cyan - Pago Conductores
                    ],
                    'hoverOffset' => 6,
                ],
            ],
            'labels' => $desglose['labels'],
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => [
                'legend' => [
                    'display' => true,
                    'position' => 'bottom',
                ],
                'tooltip' => [
                    'callbacks' => [
                        'label' => "function(context) { return ' ' + context.label + ': S/ ' + Number(context.raw).toLocaleString('es-PE', {minimumFractionDigits: 2, maximumFractionDigits: 2}); }",
                    ],
                ],
            ],
        ];
    }
}
