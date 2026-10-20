<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vehiculo extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected static function booted(): void
    {
        static::addGlobalScope('no_eliminados', function (Builder $builder) {
            $builder->where($builder->getModel()->getTable() . '.estado', '!=', '*');
        });

        static::creating(function (Vehiculo $vehiculo) {
            if (empty($vehiculo->empresa_id)) {
                $vehiculo->empresa_id = auth()->user()?->empresa_id ?? 1;
            }
        });
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }

    public function cisterna(): BelongsTo
    {
        return $this->belongsTo(Cisterna::class);
    }

    public function conductor(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Conductor::class)
            ->ofMany(['id' => 'max'], function (Builder $query) {
                $query->where('estado', 'A');
            });
    }

    public function conductores(): HasMany
    {
        return $this->hasMany(Conductor::class);
    }

    public function abastecimientos(): \Illuminate\Database\Eloquent\Relations\HasManyThrough
    {
        return $this->hasManyThrough(AbastecimientoPetroleo::class, Conductor::class);
    }

    public function viajes(): \Illuminate\Database\Eloquent\Relations\HasManyThrough
    {
        return $this->hasManyThrough(Viaje::class, Conductor::class);
    }

    public function liquidaciones(): HasMany
    {
        return $this->hasMany(LiquidacionOperativa::class);
    }

    public function gastosMaestranza(): HasMany
    {
        return $this->hasMany(GastoMaestranza::class);
    }
}
