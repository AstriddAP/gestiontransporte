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
     * Días máximos de diferencia entre abastecimientos consecutivos para
     * agruparlos como un único bloque de combustible (igual a como lo
     * anota el operador en el cuaderno: 20 gal + 40 gal = 60 gal).
     */
    private const MAX_DIAS_AGRUPAMIENTO = 3;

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
     * Lógica:
     * 1. Obtiene todos los abastecimientos ordenados por fecha.
     * 2. Agrupa los abastecimientos consecutivos que estén a ≤ MAX_DIAS_AGRUPAMIENTO
     *    días de diferencia en un único "bloque" (suma de galones).
     *    Ej: 14/08 (20 gal) + 17/08 (40 gal) → bloque de 60 gal desde 14/08.
     * 3. Para cada bloque, distribuye su costo total entre los viajes realizados
     *    en el intervalo [inicio_bloque, inicio_siguiente_bloque).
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
            Viaje::where('conductor_id', $conductorId)->update(['costo_combustible_asignado' => 0]);
            return;
        }

        // 2. Agrupar abastecimientos cercanos en bloques
        $bloques = $this->agruparAbastecimientos($abastecimientos);

        // 3. Viajes anteriores al primer bloque → costo 0
        $primerBloqueFecha = $bloques[0]['fecha_inicio'];
        Viaje::where('conductor_id', $conductorId)
            ->where(function ($q) use ($primerBloqueFecha) {
                $q->where('fecha_hora_ingreso', '<', $primerBloqueFecha)
                  ->orWhere(function ($sub) use ($primerBloqueFecha) {
                      $sub->whereNull('fecha_hora_ingreso')
                          ->where('created_at', '<', $primerBloqueFecha);
                  });
            })
            ->update(['costo_combustible_asignado' => 0]);

        // 4. Recorrer cada bloque y distribuir su costo entre los viajes del intervalo
        $totalBloques = count($bloques);
        for ($i = 0; $i < $totalBloques; $i++) {
            $bloque       = $bloques[$i];
            $fechaInicio  = $bloque['fecha_inicio'];
            $totalGalones = $bloque['total_galones'];
            $fechaFin     = isset($bloques[$i + 1]) ? $bloques[$i + 1]['fecha_inicio'] : null;

            // Precio vigente a la fecha de inicio del bloque
            $precioPorGalon   = $this->obtenerPrecioPetroleoVigente($fechaInicio);
            $costoTotalBloque = $totalGalones * $precioPorGalon;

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
     * Agrupa abastecimientos consecutivos cuya diferencia entre sí sea
     * igual o menor a MAX_DIAS_AGRUPAMIENTO días.
     *
     * Ejemplo con MAX = 3:
     *   10/08 (70 gal) — siguiente está a 4 días → BLOQUE NUEVO
     *   14/08 (20 gal) — siguiente está a 3 días → MISMO BLOQUE (suma)
     *   17/08 (40 gal) — fin de lista
     *
     * Resultado:
     *   Bloque 1: inicio=10/08 09:45, galones=70
     *   Bloque 2: inicio=14/08 11:45, galones=60  (20+40)
     *
     * @param  \Illuminate\Support\Collection $abastecimientos
     * @return array<int, array{fecha_inicio: mixed, total_galones: float}>
     */
    private function agruparAbastecimientos($abastecimientos): array
    {
        $bloques      = [];
        $bloqueActual = null;
        $ultimaFecha  = null;

        foreach ($abastecimientos as $abastecimiento) {
            $fechaActual = Carbon::parse($abastecimiento->fecha_hora_abastecimiento);

            if ($bloqueActual === null) {
                // Primer abastecimiento → inicia el primer bloque
                $bloqueActual = [
                    'fecha_inicio'  => $abastecimiento->fecha_hora_abastecimiento,
                    'total_galones' => (float) $abastecimiento->cantidad_galones,
                ];
            } else {
                $diasDiferencia = $ultimaFecha->diffInDays($fechaActual);

                if ($diasDiferencia <= self::MAX_DIAS_AGRUPAMIENTO) {
                    // Dentro de la ventana → sumar galones al bloque actual
                    $bloqueActual['total_galones'] += (float) $abastecimiento->cantidad_galones;
                } else {
                    // Fuera de la ventana → cerrar bloque y abrir uno nuevo
                    $bloques[]    = $bloqueActual;
                    $bloqueActual = [
                        'fecha_inicio'  => $abastecimiento->fecha_hora_abastecimiento,
                        'total_galones' => (float) $abastecimiento->cantidad_galones,
                    ];
                }
            }

            $ultimaFecha = $fechaActual;
        }

        // Agregar el último bloque pendiente
        if ($bloqueActual !== null) {
            $bloques[] = $bloqueActual;
        }

        return $bloques;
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
