<?php

namespace App\Filament\Widgets;

use App\Models\Vehiculo;
use App\Services\MetricasProduccionService;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

class ProduccionInversionChart extends ChartWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 2;

    protected int | string | array $columnSpan = 1;

    public function getHeading(): string
    {
        $vehiculoId = !empty($this->filters['vehiculo_id']) ? (int) $this->filters['vehiculo_id'] : null;
        $sujeto = 'Toda la Flota';

        if ($vehiculoId) {
            $vehiculo = Vehiculo::find($vehiculoId);
            $sujeto = $vehiculo ? "Carro {$vehiculo->placa}" : "Carro ID #{$vehiculoId}";
        }

        return "Evolución Semanal — {$sujeto} (Ingresos vs Costos)";
    }

    protected function getData(): array
    {
        $service = app(MetricasProduccionService::class);
        $vehiculoId = !empty($this->filters['vehiculo_id']) ? (int) $this->filters['vehiculo_id'] : null;
        $fechaDesde = !empty($this->filters['fecha_desde']) ? $this->filters['fecha_desde'] : null;
        $fechaHasta = !empty($this->filters['fecha_hasta']) ? $this->filters['fecha_hasta'] : null;

        $historico = $service->obtenerComparativoGrafico($vehiculoId, $fechaDesde, $fechaHasta);

        return [
            'datasets' => [
                [
                    'label' => 'Ingreso Cobrado en Cuenta (+6%)',
                    'data' => $historico['produccion'],
                    'borderColor' => '#10b981',
                    'backgroundColor' => 'rgba(16, 185, 129, 0.15)',
                    'fill' => true,
                    'tension' => 0.4,
                    'pointBackgroundColor' => '#10b981',
                    'pointBorderColor' => '#ffffff',
                    'pointBorderWidth' => 2,
                    'pointRadius' => 5,
                    'pointHoverRadius' => 8,
                ],
                [
                    'label' => 'Costos Operativos (Inversión)',
                    'data' => $historico['inversion'],
                    'borderColor' => '#f43f5e',
                    'backgroundColor' => 'rgba(244, 63, 94, 0.12)',
                    'fill' => true,
                    'tension' => 0.4,
                    'pointBackgroundColor' => '#f43f5e',
                    'pointBorderColor' => '#ffffff',
                    'pointBorderWidth' => 2,
                    'pointRadius' => 5,
                    'pointHoverRadius' => 8,
                ],
                [
                    'label' => 'Utilidad Operativa Líquida',
                    'data' => $historico['utilidad'],
                    'borderColor' => '#06b6d4',
                    'backgroundColor' => 'rgba(6, 182, 212, 0.20)',
                    'fill' => true,
                    'tension' => 0.4,
                    'pointBackgroundColor' => '#06b6d4',
                    'pointBorderColor' => '#ffffff',
                    'pointBorderWidth' => 2,
                    'pointRadius' => 6,
                    'pointHoverRadius' => 9,
                ],
            ],
            'labels' => $historico['labels'],
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getOptions(): RawJs
    {
        return RawJs::make(<<<JS
        {
            responsive: true,
            maintainAspectRatio: true,
            aspectRatio: 2,
            interaction: {
                mode: 'index',
                intersect: false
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
                            size: 12,
                            weight: '600'
                        }
                    }
                },
                tooltip: {
                    padding: 12,
                    cornerRadius: 10,
                    callbacks: {
                        label: function(context) {
                            var valor = Number(context.raw || 0).toLocaleString('es-PE', {
                                minimumFractionDigits: 2,
                                maximumFractionDigits: 2
                            });
                            return '  ' + (context.dataset.label || '') + ': S/ ' + valor;
                        }
                    }
                }
            },
            scales: {
                x: {
                    grid: {
                        display: false
                    }
                },
                y: {
                    beginAtZero: true,
                    grid: {
                        color: 'rgba(156, 163, 175, 0.10)'
                    },
                    ticks: {
                        callback: function(value) {
                            return 'S/ ' + Number(value).toLocaleString('es-PE');
                        },
                        font: {
                            size: 11
                        }
                    }
                }
            }
        }
        JS);
    }
}
