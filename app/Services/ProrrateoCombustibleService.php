<?php

namespace App\Services;

use App\Models\AbastecimientoPetroleo;
use App\Models\Conductor;
use App\Models\PrecioPetroleo;
use App\Models\Viaje;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class ProrrateoCombustibleService
{
    /**
     * Recalcula el prorrateo de combustible para todos los conductores.
     */
    public function recalcularTodos(): void
    {
        $conductores = Conductor::pluck('id');
        foreach ($conductores as $conductorId) {
            $this->recalcularPorConductor($conductorId);
        }
    }

    /**
     * Recalcula el prorrateo de combustible para un conductor específico.
     */
    public function recalcularPorConductor(?int $conductorId): void
    {
        if (!$conductorId) {
            return;
        }

        // 1. Obtener todos los abastecimientos del conductor ordenados por fecha ascendente
        $abastecimientos = AbastecimientoPetroleo::where('conductor_id', $conductorId)
            ->orderBy('fecha_hora_abastecimiento', 'asc')
            ->get();

        if ($abastecimientos->isEmpty()) {
            // Si no hay abastecimientos registrados, el costo asignado es 0
            Viaje::where('conductor_id', $conductorId)->update(['costo_combustible_asignado' => 0]);
            return;
        }

        // 2. Si hay viajes anteriores al primer abastecimiento registrado, asignamos costo 0
        $primerTanqueoFecha = $abastecimientos->first()->fecha_hora_abastecimiento;
        Viaje::where('conductor_id', $conductorId)
            ->where(function ($q) use ($primerTanqueoFecha) {
                $q->where('fecha_hora_ingreso', '<', $primerTanqueoFecha)
                  ->orWhere(function ($sub) use ($primerTanqueoFecha) {
                      $sub->whereNull('fecha_hora_ingreso')
                          ->where('created_at', '<', $primerTanqueoFecha);
                  });
            })
            ->update(['costo_combustible_asignado' => 0]);

        // 3. Recorrer cada abastecimiento y distribuir su costo en los viajes del intervalo
        for ($i = 0; $i < $abastecimientos->count(); $i++) {
            $actual = $abastecimientos[$i];
            $fechaInicio = $actual->fecha_hora_abastecimiento;
            $siguiente = $abastecimientos->get($i + 1);
            $fechaFin = $siguiente ? $siguiente->fecha_hora_abastecimiento : null;

            // Obtener el precio del petróleo vigente en la fecha del abastecimiento
            $precioPorGalon = $this->obtenerPrecioPetroleoVigente($fechaInicio);
            $costoTotalTanqueo = (float) $actual->cantidad_galones * $precioPorGalon;

            // Buscar IDs de viajes realizados en este intervalo [fechaInicio, fechaFin)
            $queryViajes = Viaje::where('conductor_id', $conductorId)
                ->where(function ($q) use ($fechaInicio) {
                    $q->where('fecha_hora_ingreso', '>=', $fechaInicio)
                      ->orWhere(function ($sub) use ($fechaInicio) {
                          $sub->whereNull('fecha_hora_ingreso')
                              ->where('created_at', '>=', $fechaInicio);
                      });
                });

            if ($fechaFin) {
                $queryViajes->where(function ($q) use ($fechaFin) {
                    $q->where('fecha_hora_ingreso', '<', $fechaFin)
                      ->orWhere(function ($sub) use ($fechaFin) {
                          $sub->whereNull('fecha_hora_ingreso')
                              ->where('created_at', '<', $fechaFin);
                      });
                });
            }

            $viajeIds = $queryViajes->pluck('id');
            $totalViajesIntervalo = $viajeIds->count();

            if ($totalViajesIntervalo > 0) {
                $costoPorViaje = round($costoTotalTanqueo / $totalViajesIntervalo, 2);
                // Optimización: actualización masiva en 1 sola query
                Viaje::whereIn('id', $viajeIds)->update(['costo_combustible_asignado' => $costoPorViaje]);
            }
        }
    }

    /**
     * Obtiene el precio por galón vigente a una fecha dada.
     */
    public function obtenerPrecioPetroleoVigente($fecha): float
    {
        $fechaStr = Carbon::parse($fecha)->format('Y-m-d');

        $precio = PrecioPetroleo::where('fecha_inicio_vigencia', '<=', $fechaStr)
            ->where(function ($q) use ($fechaStr) {
                $q->whereNull('fecha_fin_vigencia')
                  ->orWhere('fecha_fin_vigencia', '>=', $fechaStr);
            })
            ->latest('fecha_inicio_vigencia')
            ->value('precio_por_galon');

        if (!$precio) {
            $precio = PrecioPetroleo::latest('fecha_inicio_vigencia')->value('precio_por_galon') ?? 15.50;
        }

        return (float) $precio;
    }
}
