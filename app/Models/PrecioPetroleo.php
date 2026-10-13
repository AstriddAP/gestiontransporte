<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PrecioPetroleo extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected static function booted(): void
    {
        static::creating(function (PrecioPetroleo $nuevo) {
            if (empty($nuevo->empresa_id)) {
                $nuevo->empresa_id = auth()->user()?->empresa_id ?? 1;
            }

            $nuevo->fecha_fin_vigencia = null;

            // Al crear un nuevo precio, cerramos la vigencia del anterior de la misma empresa
            $fechaInicio = \Carbon\Carbon::parse($nuevo->fecha_inicio_vigencia);
            $anterior = PrecioPetroleo::whereNull('fecha_fin_vigencia')
                ->where('empresa_id', $nuevo->empresa_id)
                ->latest('fecha_inicio_vigencia')
                ->first();

            if ($anterior) {
                // El precio anterior culmina el día previo al inicio del nuevo
                $fechaFin = $fechaInicio->copy()->subDay()->format('Y-m-d');
                $anterior->update(['fecha_fin_vigencia' => $fechaFin]);
            }
        });

        static::saved(function () {
            if (class_exists(\App\Services\ProrrateoCombustibleService::class)) {
                app(\App\Services\ProrrateoCombustibleService::class)->recalcularTodos();
            }
        });
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }
}
