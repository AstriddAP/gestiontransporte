<?php

namespace App\Services;

use App\Models\AbastecimientoPetroleo;
use App\Models\GastoMaestranza;
use App\Models\PrecioCartavio;
use App\Models\Vehiculo;
use App\Models\Viaje;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class MetricasProduccionService
{
    /**
     * Aplica filtro de empresa si el usuario no es de sistemas.
     */
    protected function aplicarFiltroEmpresa($query, ?string $tabla = null): void
    {
        $user = auth()->user();
        if ($user && !$user->esSistemas() && $user->empresa_id) {
            $columna = $tabla ? "{$tabla}.empresa_id" : 'empresa_id';
            $query->where($columna, $user->empresa_id);
        }
    }

    /**
     * Obtiene la tarifa vigente por tonelada de Cartavio.
     */
    public function obtenerTarifaCartavio(): float
    {
        $tarifa = PrecioCartavio::latest('fecha_inicio_vigencia')->value('precio_por_tonelada');
        return $tarifa ? (float) $tarifa : 6.04;
    }

    /**
     * Obtiene el resumen general de producción e inversión.
     */
    public function obtenerResumen(?int $vehiculoId = null, ?string $fechaDesde = null, ?string $fechaHasta = null): array
    {
        $tarifaCartavio = $this->obtenerTarifaCartavio();

        // 1. Query de Viajes
        $viajesQuery = Viaje::query();
        $this->aplicarFiltroEmpresa($viajesQuery, 'viajes');

        if ($vehiculoId) {
            $viajesQuery->whereHas('conductor', function ($q) use ($vehiculoId) {
                $q->where('vehiculo_id', $vehiculoId);
            });
        }

        if ($fechaDesde) {
            $viajesQuery->whereDate('fecha_hora_salida', '>=', $fechaDesde);
        }

        if ($fechaHasta) {
            $viajesQuery->whereDate('fecha_hora_salida', '<=', $fechaHasta);
        }

        $totalViajes = (int) $viajesQuery->count();
        $totalKg = (float) $viajesQuery->sum('peso_neto_kg');
        $totalTn = round($totalKg / 1000, 3);

        // Producción
        $produccionBruta = round($totalTn * $tarifaCartavio, 2);
        $adicionalSeisPorciento = round($produccionBruta * 0.06, 2);
        $produccionTotal = round($produccionBruta + $adicionalSeisPorciento, 2);

        // Inversión: Combustible desde viajes
        $gastoCombustible = (float) $viajesQuery->sum('costo_combustible_asignado');

        // Inversión: Pago a Conductores (S/ 20 por viaje de Lunes a Domingo)
        $pagoConductor = (float) ($totalViajes * 20);

        // Inversión: Gastos Maestranza
        $gastosMaestranzaQuery = GastoMaestranza::query();
        $this->aplicarFiltroEmpresa($gastosMaestranzaQuery, 'gasto_maestranzas');

        if ($vehiculoId) {
            $gastosMaestranzaQuery->where('vehiculo_id', $vehiculoId);
        }

        if ($fechaDesde) {
            $gastosMaestranzaQuery->whereDate('fecha_gasto', '>=', $fechaDesde);
        }

        if ($fechaHasta) {
            $gastosMaestranzaQuery->whereDate('fecha_gasto', '<=', $fechaHasta);
        }

        $gastoMaestranza = (float) $gastosMaestranzaQuery->sum('costo');

        // Galones de Abastecimientos
        $abastecimientosQuery = AbastecimientoPetroleo::query();
        $this->aplicarFiltroEmpresa($abastecimientosQuery, 'abastecimiento_petroleos');

        if ($vehiculoId) {
            $abastecimientosQuery->whereHas('conductor', function ($q) use ($vehiculoId) {
                $q->where('vehiculo_id', $vehiculoId);
            });
        }

        if ($fechaDesde) {
            $abastecimientosQuery->whereDate('fecha_hora_abastecimiento', '>=', $fechaDesde);
        }

        if ($fechaHasta) {
            $abastecimientosQuery->whereDate('fecha_hora_abastecimiento', '<=', $fechaHasta);
        }

        $totalGalones = (float) $abastecimientosQuery->sum('cantidad_galones');

        // Inversión: Viáticos (se calculan a partir de las liquidaciones o semanas operativas)
        $desgloseSemanas = $this->obtenerDesgloseSemanal($vehiculoId, $fechaDesde, $fechaHasta);
        $totalViaticos = (float) $desgloseSemanas->sum('viaticos');

        // Totales consolidados y desglose de facturación / detracciones
        $inversionTotal = round($gastoCombustible + $gastoMaestranza + $pagoConductor + $totalViaticos, 2);
        $utilidadNeta = round($produccionTotal - $inversionTotal, 2); // Utilidad neta directa en bolsillo (+6% - inversión)
        $margenPorcentaje = $produccionTotal > 0 ? round(($utilidadNeta / $produccionTotal) * 100, 1) : 0;

        /**
         * LÓGICA CONTABLE Y MECÁNICA DE FACTURACIÓN (CARTAVIO / SPOT SUNAT):
         *
         * 1. Flete Base (Producción / Valor del Servicio Prestado):
         *    $subtotalFlete = Total Toneladas x Tarifa Cartavio (ej. 2,112.29 TN x S/ 6.04 = S/ 12,758.23).
         *    Representa el valor intrínseco del transporte realizado antes de impuestos y retenciones.
         *
         * 2. Factura Comercial con IGV (+18%):
         *    $igvFactura = round($subtotalFlete * 0.18, 2); (ej. S/ 2,296.48)
         *    $facturaTotal = $subtotalFlete + $igvFactura; (ej. S/ 15,054.71, correspondiente a Base * 1.18).
         *
         * 3. Mecánica SPOT Detracciones y Abono en Cuenta:
         *    - Norma SUNAT estricta: La detracción del 12% se calcula sobre el total facturado
         *      (S/ 15,054.71 x 12% = S/ 1,806.57 al Banco de la Nación) y a cuenta ingresa el 88% restante (S/ 13,248.14).
         *    - Atajo Operativo Comercial Cartavio (aplicado en este sistema):
         *      Diferencial aritmético (+18% IGV facturado - 12% detracción bancaria = +6% directo sobre flete base):
         *      a) Ingreso Cobrado en Cuenta (+6%): $subtotalFlete * 1.06 = S/ 13,523.72 (dinero que efectivamente ingresa al banco).
         *      b) Fondo Detracciones (Banco de la Nación 12%): $subtotalFlete * 0.12 = S/ 1,530.99.
         *      Ecuación de cuadre financiero: 1.06 (Bolsillo) + 0.12 (Detracción) = 1.18 (Factura con IGV).
         *      S/ 13,523.72 + S/ 1,530.99 = S/ 15,054.71.
         *
         * 4. Utilidad Operativa Líquida:
         *    $utilidadNeta = Ingreso Cobrado en Cuenta (+6%) - Inversión Total (Costos Operativos).
         *    (ej. S/ 13,523.72 - S/ 8,215.44 = S/ 5,308.28 de margen neto disponible).
         */
        $subtotalFlete = $produccionBruta;
        $igvFactura = round($subtotalFlete * 0.18, 2);
        $facturaTotal = round($subtotalFlete + $igvFactura, 2);
        $detraccionBanco = round($subtotalFlete * 0.12, 2);
        $liquidoBolsillo = $produccionTotal;
        $utilidadConDetraccion = round($utilidadNeta + $detraccionBanco, 2);

        $promedioProduccionViaje = $totalViajes > 0 ? round($produccionTotal / $totalViajes, 2) : 0;
        $promedioInversionViaje = $totalViajes > 0 ? round($inversionTotal / $totalViajes, 2) : 0;
        $promedioUtilidadViaje = $totalViajes > 0 ? round($utilidadNeta / $totalViajes, 2) : 0;

        return [
            'total_viajes' => $totalViajes,
            'total_toneladas' => $totalTn,
            'tarifa_cartavio' => $tarifaCartavio,
            // Desglose Factura / SUNAT
            'subtotal_flete' => $subtotalFlete, // Flete Base / Producción
            'flete_base' => $subtotalFlete,     // Alias aclaratorio
            'igv_factura' => $igvFactura,
            'factura_total' => $facturaTotal,
            'detraccion_banco' => $detraccionBanco, // Fondo Detracciones (Banco de la Nación)
            'fondo_detracciones' => $detraccionBanco, // Alias aclaratorio
            'adicional_seis_porciento' => $adicionalSeisPorciento,
            'produccion_total' => $produccionTotal,
            'liquido_bolsillo' => $liquidoBolsillo, // Ingreso Cobrado en Cuenta (+6%)
            'ingreso_cobrado_cuenta' => $liquidoBolsillo, // Alias aclaratorio
            // Inversión / Costos Operativos
            'gasto_combustible' => round($gastoCombustible, 2),
            'gasto_maestranza' => round($gastoMaestranza, 2),
            'pago_conductor' => round($pagoConductor, 2),
            'total_viaticos' => round($totalViaticos, 2),
            'inversion_total' => $inversionTotal,
            // Resultados Operativos
            'utilidad_neta' => $utilidadNeta, // Utilidad Operativa Líquida
            'utilidad_operativa_liquida' => $utilidadNeta, // Alias aclaratorio
            'utilidad_con_detraccion' => $utilidadConDetraccion,
            'margen_porcentaje' => $margenPorcentaje,
            'total_galones' => round($totalGalones, 2),
            'promedio_produccion_viaje' => $promedioProduccionViaje,
            'promedio_inversion_viaje' => $promedioInversionViaje,
            'promedio_utilidad_viaje' => $promedioUtilidadViaje,
        ];
    }

    /**
     * Agrupa la producción y costos semana por semana tal como se anota en la hoja de control.
     */
    public function obtenerDesgloseSemanal(?int $vehiculoId = null, ?string $fechaDesde = null, ?string $fechaHasta = null): Collection
    {
        $tarifaCartavio = $this->obtenerTarifaCartavio();

        $viajesQuery = Viaje::query()->whereNotNull('fecha_hora_salida');
        $this->aplicarFiltroEmpresa($viajesQuery, 'viajes');

        if ($vehiculoId) {
            $viajesQuery->whereHas('conductor', fn($q) => $q->where('vehiculo_id', $vehiculoId));
        }

        if ($fechaDesde) {
            $viajesQuery->whereDate('fecha_hora_salida', '>=', $fechaDesde);
        }

        if ($fechaHasta) {
            $viajesQuery->whereDate('fecha_hora_salida', '<=', $fechaHasta);
        }

        // Agrupar viajes por semana (lunes a domingo)
        $viajes = $viajesQuery->orderBy('fecha_hora_salida', 'asc')->get();

        $semanasAgrupadas = $viajes->groupBy(function (Viaje $viaje) {
            $fecha = Carbon::parse($viaje->fecha_hora_salida);
            return $fecha->startOfWeek(Carbon::MONDAY)->format('Y-m-d');
        });

        $resultado = collect();

        foreach ($semanasAgrupadas as $lunesStr => $viajesSemana) {
            $inicioSemana = Carbon::parse($lunesStr);
            $finSemana = $inicioSemana->copy()->endOfWeek(Carbon::SUNDAY);

            $fechaInicioFormat = $inicioSemana->format('d/m/Y');
            $fechaFinFormat = $finSemana->format('d/m/Y');

            $totalViajes = $viajesSemana->count();
            $totalTn = round($viajesSemana->sum('peso_neto_kg') / 1000, 3);

            $subtotalFlete = round($totalTn * $tarifaCartavio, 2);
            $adicionalSeis = round($subtotalFlete * 0.06, 2);
            $liquidoBolsillo = round($subtotalFlete + $adicionalSeis, 2);

            $facturaTotal = round($subtotalFlete * 1.18, 2);
            $detraccionDoce = round($subtotalFlete * 0.12, 2);

            // Combustible de los viajes de esa semana
            $gastoCombustible = (float) $viajesSemana->sum('costo_combustible_asignado');

            // Pago conductor semana (S/ 20 por viaje de Lunes a Domingo)
            $pagoConductor = $totalViajes * 20;

            // Maestranza de esa semana
            $maestranzaQuery = GastoMaestranza::query()
                ->whereBetween('fecha_gasto', [$inicioSemana->format('Y-m-d'), $finSemana->format('Y-m-d')]);
            $this->aplicarFiltroEmpresa($maestranzaQuery, 'gasto_maestranzas');
            if ($vehiculoId) {
                $maestranzaQuery->where('vehiculo_id', $vehiculoId);
            }
            $gastoMaestranza = (float) $maestranzaQuery->sum('costo');

            // Viáticos de esa semana (de la liquidación registrada o S/ 210 estándar por semana de 7 días x S/ 30)
            $liqSemanaQuery = \App\Models\LiquidacionOperativa::query()
                ->where('fecha_inicio_corte', '<=', $finSemana->format('Y-m-d'))
                ->where('fecha_fin_corte', '>=', $inicioSemana->format('Y-m-d'));
            $this->aplicarFiltroEmpresa($liqSemanaQuery, 'liquidacion_operativas');
            if ($vehiculoId) {
                $liqSemanaQuery->where('vehiculo_id', $vehiculoId);
            }
            $liquidacionesSemana = $liqSemanaQuery->get();

            if ($liquidacionesSemana->isNotEmpty()) {
                $viaticosSemana = (float) $liquidacionesSemana->sum('total_viaticos');
            } else {
                $vehiculosActivos = $vehiculoId ? 1 : $viajesSemana->pluck('conductor.vehiculo_id')->unique()->filter()->count();
                $viaticosSemana = ($vehiculosActivos > 0 ? $vehiculosActivos : 1) * 210.0;
            }

            $inversionSemana = round($gastoCombustible + $gastoMaestranza + $pagoConductor + $viaticosSemana, 2);
            $saldoNetoBolsillo = round($liquidoBolsillo - $inversionSemana, 2);

            $resultado->push([
                'semana_label' => "Semana del {$fechaInicioFormat} al {$fechaFinFormat}",
                'inicio' => $inicioSemana->format('Y-m-d'),
                'fin' => $finSemana->format('Y-m-d'),
                'viajes' => $totalViajes,
                'toneladas' => $totalTn,
                'subtotal_flete' => $subtotalFlete,
                'factura_total' => $facturaTotal,
                'detraccion_banco' => $detraccionDoce,
                'liquido_bolsillo' => $liquidoBolsillo,
                'gasto_combustible' => $gastoCombustible,
                'gasto_maestranza' => $gastoMaestranza,
                'pago_conductor' => $pagoConductor,
                'viaticos' => $viaticosSemana,
                'inversion_total' => $inversionSemana,
                'saldo_neto' => $saldoNetoBolsillo,
            ]);
        }

        return $resultado;
    }

    /**
     * Obtiene la comparativa mensual (Producción vs Inversión vs Utilidad) para gráficos.
     */
    public function obtenerComparativoMensual(?int $vehiculoId = null, int $meses = 6): array
    {
        $labels = [];
        $produccionData = [];
        $inversionData = [];
        $utilidadData = [];

        $fechaFin = Carbon::now()->endOfMonth();
        $fechaInicio = Carbon::now()->subMonths($meses - 1)->startOfMonth();

        $cursor = $fechaInicio->copy();
        while ($cursor <= $fechaFin) {
            $mesInicio = $cursor->copy()->startOfMonth()->format('Y-m-d');
            $mesFin = $cursor->copy()->endOfMonth()->format('Y-m-d');

            $resumen = $this->obtenerResumen($vehiculoId, $mesInicio, $mesFin);

            $nombreMes = ucfirst($cursor->translatedFormat('M Y'));
            $labels[] = $nombreMes;
            $produccionData[] = $resumen['produccion_total'];
            $inversionData[] = $resumen['inversion_total'];
            $utilidadData[] = $resumen['utilidad_neta'];

            $cursor->addMonth();
        }

        return [
            'labels' => $labels,
            'produccion' => $produccionData,
            'inversion' => $inversionData,
            'utilidad' => $utilidadData,
        ];
    }

    /**
     * Obtiene los datos comparativos para el gráfico de evolución (Producción/Cobro vs Inversión vs Margen Líquido).
     * Adapta la escala a vista semanal eliminando períodos vacíos en cero para evitar montañas artificiales.
     */
    public function obtenerComparativoGrafico(?int $vehiculoId = null, ?string $fechaDesde = null, ?string $fechaHasta = null): array
    {
        $semanas = $this->obtenerDesgloseSemanal($vehiculoId, $fechaDesde, $fechaHasta);

        // Si tenemos semanas con operaciones en el rango, usamos vista semanal (sin ceros artificiales)
        if ($semanas->isNotEmpty()) {
            $labels = [];
            $produccionData = [];
            $inversionData = [];
            $utilidadData = [];

            foreach ($semanas as $semana) {
                // Formato semanal conciso y legible, ej. "Sem 10/08 - 16/08"
                $inicio = Carbon::parse($semana['inicio'])->format('d/m');
                $fin = Carbon::parse($semana['fin'])->format('d/m');
                $labels[] = "Sem {$inicio} - {$fin}";

                // Serie Verde: Dinero efectivamente ingresado en cuenta (Flete Base + 6%)
                $produccionData[] = (float) $semana['liquido_bolsillo'];
                // Serie Roja: Costos operativos de la semana
                $inversionData[] = (float) $semana['inversion_total'];
                // Serie Celeste: Margen neto disponible (Utilidad Operativa Líquida)
                $utilidadData[] = (float) $semana['saldo_neto'];
            }

            return [
                'escala' => 'semanal',
                'labels' => $labels,
                'produccion' => $produccionData,
                'inversion' => $inversionData,
                'utilidad' => $utilidadData,
            ];
        }

        // Si no hay semanas en el rango específico, buscar actividad histórica filtrando meses vacíos en cero
        $historicoMensual = $this->obtenerComparativoMensual($vehiculoId, 12);

        $labelsFiltrados = [];
        $produccionFiltrada = [];
        $inversionFiltrada = [];
        $utilidadFiltrada = [];

        foreach ($historicoMensual['labels'] as $i => $lbl) {
            // Eliminar meses que estén completamente en cero para evitar la montaña artificial
            if ($historicoMensual['produccion'][$i] > 0 || $historicoMensual['inversion'][$i] > 0) {
                $labelsFiltrados[] = $lbl;
                $produccionFiltrada[] = $historicoMensual['produccion'][$i];
                $inversionFiltrada[] = $historicoMensual['inversion'][$i];
                $utilidadFiltrada[] = $historicoMensual['utilidad'][$i];
            }
        }

        return [
            'escala' => 'mensual',
            'labels' => $labelsFiltrados,
            'produccion' => $produccionFiltrada,
            'inversion' => $inversionFiltrada,
            'utilidad' => $utilidadFiltrada,
        ];
    }

    /**
     * Obtiene el desglose de inversión para gráficos circulares.
     */
    public function obtenerDesgloseInversion(?int $vehiculoId = null, ?string $fechaDesde = null, ?string $fechaHasta = null): array
    {
        $resumen = $this->obtenerResumen($vehiculoId, $fechaDesde, $fechaHasta);

        return [
            'labels' => ['Petróleo / Combustible', 'Maestranza y Repuestos', 'Pago a Conductores', 'Viáticos'],
            'data' => [
                $resumen['gasto_combustible'],
                $resumen['gasto_maestranza'],
                $resumen['pago_conductor'],
                $resumen['total_viaticos'],
            ],
            'total' => $resumen['inversion_total'],
        ];
    }

    /**
     * Obtiene el ranking comparativo de todos los vehículos.
     */
    public function obtenerRankingVehiculos(?string $fechaDesde = null, ?string $fechaHasta = null): Collection
    {
        $vehiculosQuery = Vehiculo::with(['conductor', 'empresa']);
        $this->aplicarFiltroEmpresa($vehiculosQuery, 'vehiculos');

        $vehiculos = $vehiculosQuery->get();

        return $vehiculos->map(function (Vehiculo $vehiculo) use ($fechaDesde, $fechaHasta) {
            $resumen = $this->obtenerResumen($vehiculo->id, $fechaDesde, $fechaHasta);

            return [
                'id' => $vehiculo->id,
                'placa' => $vehiculo->placa,
                'conductor' => $vehiculo->conductor ? $vehiculo->conductor->nombres_apellidos : 'Sin Conductor Asignado',
                'empresa' => $vehiculo->empresa?->razon_social ?? '-',
                'viajes' => $resumen['total_viajes'],
                'toneladas' => $resumen['total_toneladas'],
                'produccion' => $resumen['produccion_total'],
                'gasto_combustible' => $resumen['gasto_combustible'],
                'gasto_maestranza' => $resumen['gasto_maestranza'],
                'inversion' => $resumen['inversion_total'],
                'utilidad' => $resumen['utilidad_neta'],
                'margen' => $resumen['margen_porcentaje'],
            ];
        })->sortByDesc('produccion')->values();
    }
}
