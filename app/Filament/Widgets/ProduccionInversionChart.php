<?php

namespace App\Filament\Widgets;

use App\Models\Vehiculo;
use App\Services\MetricasProduccionService;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

class ProduccionInversionChart extends ChartWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 2;

    protected int | string | array $columnSpan = [
        'default' => 3,
        'xl' => 2,
    ];

    public function getHeading(): string
    {
        $vehiculoId = !empty($this->filters['vehiculo_id']) ? (int) $this->filters['vehiculo_id'] : null;

        if ($vehiculoId) {
            $vehiculo = Vehiculo::find($vehiculoId);
            $placa = $vehiculo ? $vehiculo->placa : "ID #{$vehiculoId}";
            return "Evolución Mensual — Carro {$placa} (Producción vs Inversión)";
        }

        return 'Evolución Mensual — Toda la Flota (Producción vs Inversión)';
    }

    protected function getData(): array
    {
        $service = app(MetricasProduccionService::class);
        $vehiculoId = !empty($this->filters['vehiculo_id']) ? (int) $this->filters['vehiculo_id'] : null;

        $historico = $service->obtenerComparativoMensual($vehiculoId, 6);

        return [
            'datasets' => [
                [
                    'label' => 'Producción (S/)',
                    'data' => $historico['produccion'],
                    'backgroundColor' => 'rgba(16, 185, 129, 0.85)', // Emerald
                    'borderColor' => '#10b981',
                    'borderRadius' => 4,
                ],
                [
                    'label' => 'Inversión (S/)',
                    'data' => $historico['inversion'],
                    'backgroundColor' => 'rgba(239, 68, 68, 0.85)', // Red
                    'borderColor' => '#ef4444',
                    'borderRadius' => 4,
                ],
                [
                    'label' => 'Utilidad Neta (S/)',
                    'data' => $historico['utilidad'],
                    'backgroundColor' => 'rgba(6, 182, 212, 0.85)', // Cyan
                    'borderColor' => '#06b6d4',
                    'borderRadius' => 4,
                ],
            ],
            'labels' => $historico['labels'],
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => [
                'legend' => [
                    'display' => true,
                    'position' => 'top',
                ],
                'tooltip' => [
                    'callbacks' => [
                        'label' => "function(context) { return context.dataset.label + ': S/ ' + Number(context.raw).toLocaleString('es-PE', {minimumFractionDigits: 2, maximumFractionDigits: 2}); }",
                    ],
                ],
            ],
            'scales' => [
                'y' => [
                    'beginAtZero' => true,
                    'ticks' => [
                        'callback' => "function(value) { return 'S/ ' + value.toLocaleString('es-PE'); }",
                    ],
                ],
            ],
        ];
    }
}
