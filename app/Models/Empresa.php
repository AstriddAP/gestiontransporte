<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Empresa extends Model
{
    use HasFactory;

    protected $table = 'empresas';

    protected $fillable = [
        'ruc',
        'razon_social',
        'prefijo_codigo',
        'estado',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope('no_eliminados', function (\Illuminate\Database\Eloquent\Builder $builder) {
            $builder->where('estado', '!=', '*');
        });
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function vehiculos(): HasMany
    {
        return $this->hasMany(Vehiculo::class);
    }

    public function cisternas(): HasMany
    {
        return $this->hasMany(Cisterna::class);
    }

    public function conductores(): HasMany
    {
        return $this->hasMany(Conductor::class);
    }

    public function viajes(): HasMany
    {
        return $this->hasMany(Viaje::class);
    }

    public function liquidaciones(): HasMany
    {
        return $this->hasMany(LiquidacionOperativa::class);
    }

    public function abastecimientos(): HasMany
    {
        return $this->hasMany(AbastecimientoPetroleo::class);
    }

    public function gastosMaestranza(): HasMany
    {
        return $this->hasMany(GastoMaestranza::class);
    }
}
