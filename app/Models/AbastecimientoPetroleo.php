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
        'cantidad_galones' => 'decimal:2',
        'precio_por_galon' => 'decimal:2',
        'costo_total' => 'decimal:2',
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

        static::saving(function (AbastecimientoPetroleo $item) {
            if (empty($item->precio_por_galon)) {
                $item->precio_por_galon = app(\App\Services\ProrrateoCombustibleService::class)
                    ->obtenerPrecioPetroleoVigente($item->fecha_hora_abastecimiento ?? now(), $item->empresa_id);
            }
            if (!empty($item->cantidad_galones) && !empty($item->precio_por_galon)) {
                $item->costo_total = round((float) $item->cantidad_galones * (float) $item->precio_por_galon, 2);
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

    public function grifo(): BelongsTo
    {
        return $this->belongsTo(Grifo::class);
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
