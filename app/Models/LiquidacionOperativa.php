<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LiquidacionOperativa extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected static function booted(): void
    {
        static::addGlobalScope('no_eliminados', function (Builder $builder) {
            $builder->where($builder->getModel()->getTable() . '.estado', '!=', '*');
        });

        static::creating(function (LiquidacionOperativa $liquidacion) {
            if (empty($liquidacion->empresa_id)) {
                $liquidacion->empresa_id = auth()->user()?->empresa_id ?? 1;
            }

            $empresa = Empresa::find($liquidacion->empresa_id);
            $prefijo = $empresa ? $empresa->prefijo_codigo : 'EMP';

            $ultimoNumero = static::withoutGlobalScopes()
                ->where('empresa_id', $liquidacion->empresa_id)
                ->max('numero_correlativo') ?? 0;

            $siguienteNumero = $ultimoNumero + 1;
            $liquidacion->numero_correlativo = $siguienteNumero;

            $periodo = now()->format('Y-m');
            $numeroPadded = str_pad($siguienteNumero, 4, '0', STR_PAD_LEFT);
            $liquidacion->correlativo = "{$prefijo}-{$periodo}-{$numeroPadded}";
        });
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }

    public function vehiculo(): BelongsTo
    {
        return $this->belongsTo(Vehiculo::class);
    }

    public function conductor(): BelongsTo
    {
        return $this->belongsTo(Conductor::class);
    }

    public function viajes(): HasMany
    {
        return $this->hasMany(Viaje::class, 'liquidacion_id');
    }

    public function estaBloqueada(): bool
    {
        return $this->estado === 'C';
    }
}
