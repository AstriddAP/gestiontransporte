<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AbastecimientoPetroleo extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected static function booted()
    {
        static::saved(function ($abastecimiento) {
            app(\App\Services\ProrrateoCombustibleService::class)->recalcularPorConductor($abastecimiento->conductor_id);
        });

        static::deleted(function ($abastecimiento) {
            app(\App\Services\ProrrateoCombustibleService::class)->recalcularPorConductor($abastecimiento->conductor_id);
        });
    }

    public function conductor()
    {
        return $this->belongsTo(Conductor::class);
    }
}
