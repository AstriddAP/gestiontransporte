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
            $builder->where('estado', '!=', '*');
        });

        static::creating(function (AbastecimientoPetroleo $item) {
            if (empty($item->empresa_id)) {
                $item->empresa_id = auth()->user()?->empresa_id ?? 1;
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

    public function getVehiculoAttribute()
    {
        return $this->conductor?->vehiculo;
    }
}
