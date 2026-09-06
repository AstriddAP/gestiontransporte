<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PrecioPetroleo extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected static function booted(): void
    {
        static::creating(function (PrecioPetroleo $nuevo) {
            $nuevo->fecha_fin_vigencia = null;

            // Al crear un nuevo precio, cerramos la vigencia del anterior
            $fechaInicio = \Carbon\Carbon::parse($nuevo->fecha_inicio_vigencia);
            $anterior = PrecioPetroleo::whereNull('fecha_fin_vigencia')
                ->latest('fecha_inicio_vigencia')
                ->first();

            if ($anterior) {
                // El precio anterior culmina el día previo al inicio del nuevo
                $fechaFin = $fechaInicio->copy()->subDay()->format('Y-m-d');
                $anterior->update(['fecha_fin_vigencia' => $fechaFin]);
            }
        });

        static::saved(function () {
            app(\App\Services\ProrrateoCombustibleService::class)->recalcularTodos();
        });
    }
}
