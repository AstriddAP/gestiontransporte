<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AbastecimientoPetroleo extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'fecha_hora_abastecimiento' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope('no_eliminados', function (Builder $builder) {
            $builder->where($builder->getModel()->getTable() . '.estado', '!=', '*');
        });

        static::creating(function (AbastecimientoPetroleo $item) {
            if (empty($item->empresa_id)) {
                $item->empresa_id = auth()->user()?->empresa_id ?? 1;
            }
        });

        static::saved(function (AbastecimientoPetroleo $item) {
            if ($item->conductor_id && class_exists(\App\Services\ProrrateoCombustibleService::class)) {
                app(\App\Services\ProrrateoCombustibleService::class)->recalcularPorConductor($item->conductor_id);
            }
        });

        static::deleted(function (AbastecimientoPetroleo $item) {
            if ($item->conductor_id && class_exists(\App\Services\ProrrateoCombustibleService::class)) {
                app(\App\Services\ProrrateoCombustibleService::class)->recalcularPorConductor($item->conductor_id);
            }
        });
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }

    public function conductor(): BelongsTo
    {
        return $this->belongsTo(Conductor::class);
    }

    public function abastecimientoPadre(): BelongsTo
    {
        return $this->belongsTo(AbastecimientoPetroleo::class, 'abastecimiento_padre_id');
    }

    public function abastecimientosHijos()
    {
        return $this->hasMany(AbastecimientoPetroleo::class, 'abastecimiento_padre_id');
    }

    public function getVehiculoAttribute()
    {
        return $this->conductor?->vehiculo;
    }
}
