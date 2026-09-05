<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Viaje extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected static function booted()
    {
        static::created(function ($viaje) {
            if ($viaje->foto_ticket_path) {
                \App\Jobs\ProcessTicketOcr::dispatch($viaje);
            }
        });

        static::updated(function ($viaje) {
            // Si la foto_ticket_path ha cambiado (es decir, subieron una nueva)
            if ($viaje->isDirty('foto_ticket_path') && $viaje->foto_ticket_path) {
                \App\Jobs\ProcessTicketOcr::dispatch($viaje);
            }
        });

        static::saved(function ($viaje) {
            // Solo recalcular si cambiaron campos relevantes (fecha o conductor), no si solo se actualizó el costo asignado
            if ($viaje->isDirty('fecha_hora_ingreso') || $viaje->isDirty('conductor_id') || $viaje->wasRecentlyCreated) {
                app(\App\Services\ProrrateoCombustibleService::class)->recalcularPorConductor($viaje->conductor_id);
            }
        });

        static::deleted(function ($viaje) {
            app(\App\Services\ProrrateoCombustibleService::class)->recalcularPorConductor($viaje->conductor_id);
        });
    }

    public function conductor()
    {
        return $this->belongsTo(Conductor::class);
    }
}
