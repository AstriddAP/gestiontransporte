<?php

namespace App\Filament\Widgets;

use App\Services\MetricasProduccionService;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ProduccionInversionOverview extends BaseWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 1;

    protected int | string | array $columnSpan = 'full';

    protected function getStats(): array
    {
        $service = app(MetricasProduccionService::class);

        $vehiculoId = !empty($this->filters['vehiculo_id']) ? (int) $this->filters['vehiculo_id'] : null;
        $fechaDesde = !empty($this->filters['fecha_desde']) ? $this->filters['fecha_desde'] : null;
        $fechaHasta = !empty($this->filters['fecha_hasta']) ? $this->filters['fecha_hasta'] : null;

        $resumen = $service->obtenerResumen($vehiculoId, $fechaDesde, $fechaHasta);

        $esPositivo = $resumen['utilidad_neta'] >= 0;

        return [
            Stat::make('Flete Base / Producción', 'S/ ' . number_format($resumen['subtotal_flete'], 2))
                ->description("Ingreso en cuenta (+6%): S/ " . number_format($resumen['liquido_bolsillo'], 2) . " • " . number_format($resumen['total_toneladas'], 2) . " TN")
                ->descriptionIcon('heroicon-m-truck')
                ->color('success')
                ->chart([
                    $resumen['subtotal_flete'] * 0.4,
                    $resumen['subtotal_flete'] * 0.7,
                    $resumen['subtotal_flete'] * 0.9,
                    $resumen['subtotal_flete'],
                ]),

            Stat::make('Inversión / Costos Operativos', 'S/ ' . number_format($resumen['inversion_total'], 2))
                ->description("Petróleo: S/ " . number_format($resumen['gasto_combustible'], 2) . " • Maestranza: S/ " . number_format($resumen['gasto_maestranza'], 2))
                ->descriptionIcon('heroicon-m-arrow-trending-down')
                ->color('danger')
                ->chart([
                    $resumen['inversion_total'] * 0.3,
                    $resumen['inversion_total'] * 0.6,
                    $resumen['inversion_total'] * 0.8,
                    $resumen['inversion_total'],
                ]),

            Stat::make('Utilidad Operativa Líquida', 'S/ ' . number_format($resumen['utilidad_neta'], 2))
                ->description("Margen: {$resumen['margen_porcentaje']}% • Cobrado en cuenta (+6%) menos costos")
                ->descriptionIcon($esPositivo ? 'heroicon-m-check-badge' : 'heroicon-m-exclamation-triangle')
                ->color($esPositivo ? 'primary' : 'danger')
                ->chart([
                    $resumen['utilidad_neta'] * 0.2,
                    $resumen['utilidad_neta'] * 0.5,
                    $resumen['utilidad_neta'] * 0.8,
                    $resumen['utilidad_neta'],
                ]),

            Stat::make('Fondo Detracciones (Banco de la Nación)', 'S/ ' . number_format($resumen['detraccion_banco'], 2))
                ->description("12% retenido • Factura: S/ " . number_format($resumen['factura_total'], 2) . " (+18% IGV)")
                ->descriptionIcon('heroicon-m-building-library')
                ->color('warning'),
        ];
    }
}
