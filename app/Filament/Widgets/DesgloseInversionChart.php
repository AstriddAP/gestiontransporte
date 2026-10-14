<?php

namespace App\Filament\Widgets;

use App\Services\MetricasProduccionService;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

class DesgloseInversionChart extends ChartWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 3;

    protected int | string | array $columnSpan = 1;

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
                        '#f59e0b', // Amber 500 - Combustible
                        '#f43f5e', // Rose 500 - Maestranza
                        '#0284c7', // Sky 600 - Pago Conductores
                        '#8b5cf6', // Violet 500 - Viáticos
                    ],
                    'hoverBackgroundColor' => [
                        '#d97706',
                        '#e11d48',
                        '#0369a1',
                        '#7c3aed',
                    ],
                    'borderWidth' => 2,
                    'borderColor' => '#ffffff',
                    'hoverOffset' => 8,
                ],
            ],
            'labels' => $desglose['labels'],
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getOptions(): RawJs
    {
        return RawJs::make(<<<JS
        {
            responsive: true,
            maintainAspectRatio: true,
            aspectRatio: 2,
            cutout: '65%',
            scales: {
                x: {
                    display: false
                },
                y: {
                    display: false
                }
            },
            plugins: {
                legend: {
                    display: true,
                    position: 'top',
                    labels: {
                        usePointStyle: true,
                        boxWidth: 8,
                        boxHeight: 8,
                        padding: 16,
                        font: {
                            size: 11,
                            weight: '500'
                        }
                    }
                },
                tooltip: {
                    padding: 12,
                    cornerRadius: 8,
                    callbacks: {
                        label: function(context) {
                            var valor = Number(context.raw || 0).toLocaleString('es-PE', {
                                minimumFractionDigits: 2,
                                maximumFractionDigits: 2
                            });
                            return '  ' + (context.label || '') + ': S/ ' + valor;
                        }
                    }
                }
            }
        }
        JS);
    }
}
