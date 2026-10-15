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
     *
     * Lógica controlada por el usuario (Agrupamiento Explícito):
     * 1. Las cargas 'padre' o 'independientes' definen los bloques principales.
     * 2. Si el usuario vinculó una carga secundaria (hija) a una principal, se suman
     *    sus galones al bloque principal.
     * 3. El costo del bloque se reparte entre los viajes del intervalo hasta el siguiente bloque.
     */
    public function recalcularPorConductor(?int $conductorId): void
    {
        if (!$conductorId) {
            return;
        }

        // Obtener solo las cargas principales (las que no son 'hijas' de otra)
        $abastecimientosPrincipales = AbastecimientoPetroleo::with('abastecimientosHijos')
            ->where('conductor_id', $conductorId)
            ->whereNull('abastecimiento_padre_id')
            ->orderBy('fecha_hora_abastecimiento', 'asc')
            ->get();

        if ($abastecimientosPrincipales->isEmpty()) {
            Viaje::where('conductor_id', $conductorId)->update(['costo_combustible_asignado' => 0]);
            return;
        }

        // Viajes anteriores al primer bloque -> costo 0
        $primerBloqueFecha = $abastecimientosPrincipales->first()->fecha_hora_abastecimiento;
        Viaje::where('conductor_id', $conductorId)
            ->where(function ($q) use ($primerBloqueFecha) {
                $q->where('fecha_hora_ingreso', '<', $primerBloqueFecha)
                  ->orWhere(function ($sub) use ($primerBloqueFecha) {
                      $sub->whereNull('fecha_hora_ingreso')
                          ->where('created_at', '<', $primerBloqueFecha);
                  });
            })
            ->update(['costo_combustible_asignado' => 0]);

        $totalBloques = $abastecimientosPrincipales->count();

        for ($i = 0; $i < $totalBloques; $i++) {
            $principal = $abastecimientosPrincipales[$i];
            $fechaInicio = $principal->fecha_hora_abastecimiento;

            // Galones base de la carga principal + galones de las cargas hijas que el usuario agrupó
            $galonesHijos = (float) $principal->abastecimientosHijos->sum('cantidad_galones');
            $totalGalones = ((float) $principal->cantidad_galones) + $galonesHijos;

            // El intervalo termina donde inicia el siguiente bloque principal
            $fechaFin = isset($abastecimientosPrincipales[$i + 1]) 
                ? $abastecimientosPrincipales[$i + 1]->fecha_hora_abastecimiento 
                : null;

            // Precio del bloque: si el abastecimiento tiene precio_por_galon registrado, lo usa; si no, obtiene el vigente
            $precioPrincipal = (float) ($principal->precio_por_galon ?: $this->obtenerPrecioPetroleoVigente($fechaInicio, $principal->empresa_id));
            $costoTotalBloque = ((float) $principal->cantidad_galones) * $precioPrincipal;

            // Sumar costo de cargas hijas agrupadas con su respectivo precio
            foreach ($principal->abastecimientosHijos as $hijo) {
                $precioHijo = (float) ($hijo->precio_por_galon ?: $precioPrincipal);
                $costoTotalBloque += ((float) $hijo->cantidad_galones) * $precioHijo;
            }

            // Viajes en el intervalo [fechaInicio, fechaFin)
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

            $viajeIds          = $queryViajes->pluck('id');
            $totalViajesBloque = $viajeIds->count();

            if ($totalViajesBloque > 0) {
                $costoPorViaje = round($costoTotalBloque / $totalViajesBloque, 2);
                Viaje::whereIn('id', $viajeIds)->update(['costo_combustible_asignado' => $costoPorViaje]);
            }
        }
    }

    /**
     * Obtiene el precio por galón vigente a una fecha dada, opcionalmente filtrado por empresa.
     */
    public function obtenerPrecioPetroleoVigente($fecha, $empresaId = null): float
    {
        $fechaStr = Carbon::parse($fecha)->format('Y-m-d');

        $query = PrecioPetroleo::query();
        if ($empresaId) {
            $query->where('empresa_id', $empresaId);
        }

        $precio = (clone $query)->where('fecha_inicio_vigencia', '<=', $fechaStr)
            ->where(function ($q) use ($fechaStr) {
                $q->whereNull('fecha_fin_vigencia')
                  ->orWhere('fecha_fin_vigencia', '>=', $fechaStr);
            })
            ->latest('fecha_inicio_vigencia')
            ->value('precio_por_galon');

        if (!$precio) {
            $precio = (clone $query)->latest('fecha_inicio_vigencia')->value('precio_por_galon');
        }

        if (!$precio) {
            $precio = PrecioPetroleo::latest('fecha_inicio_vigencia')->value('precio_por_galon') ?? 15.50;
        }

        return (float) $precio;
    }
}
