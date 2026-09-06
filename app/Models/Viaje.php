<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Viaje extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'fecha_salida' => 'datetime',
        'fecha_llegada' => 'datetime',
        'foto_ticket_ocr_datos' => 'array',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope('no_eliminados', function (Builder $builder) {
            $builder->where('estado', '!=', '*');
        });

        static::creating(function (Viaje $viaje) {
            if (empty($viaje->empresa_id)) {
                $viaje->empresa_id = auth()->user()?->empresa_id ?? 1;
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

    public function liquidacion(): BelongsTo
    {
        return $this->belongsTo(LiquidacionOperativa::class, 'liquidacion_id');
    }

    public function estaBloqueado(): bool
    {
        if (!$this->liquidacion_id) {
            return false;
        }

        return $this->liquidacion?->estaBloqueada() ?? false;
    }
}
