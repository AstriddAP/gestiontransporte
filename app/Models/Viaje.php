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
        'fecha_hora_salida' => 'datetime',
        'fecha_hora_ingreso' => 'datetime',
        'foto_ticket_ocr_datos' => 'array',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope('no_eliminados', function (Builder $builder) {
            $builder->where($builder->getModel()->getTable() . '.estado', '!=', '*');
        });

        static::creating(function (Viaje $viaje) {
            if (empty($viaje->empresa_id)) {
                $viaje->empresa_id = auth()->user()?->empresa_id ?? 1;
            }
        });

        static::created(function (Viaje $viaje) {
            if (!empty($viaje->foto_ticket_path)) {
                \App\Jobs\ProcessTicketOcr::dispatch($viaje);
            }
        });

        static::updated(function (Viaje $viaje) {
            // Si la foto_ticket_path ha cambiado (es decir, subieron una nueva)
            if ($viaje->isDirty('foto_ticket_path') && !empty($viaje->foto_ticket_path)) {
                \App\Jobs\ProcessTicketOcr::dispatch($viaje);
            }
        });

        static::saved(function (Viaje $viaje) {
            // Solo recalcular si cambiaron campos relevantes (fecha o conductor), no si solo se actualizó el costo asignado
            if ($viaje->isDirty('fecha_hora_ingreso') || $viaje->isDirty('conductor_id') || $viaje->wasRecentlyCreated) {
                if ($viaje->conductor_id && class_exists(\App\Services\ProrrateoCombustibleService::class)) {
                    app(\App\Services\ProrrateoCombustibleService::class)->recalcularPorConductor($viaje->conductor_id);
                }
            }
        });

        static::deleted(function (Viaje $viaje) {
            if ($viaje->conductor_id && class_exists(\App\Services\ProrrateoCombustibleService::class)) {
                app(\App\Services\ProrrateoCombustibleService::class)->recalcularPorConductor($viaje->conductor_id);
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
