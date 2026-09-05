<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PrecioPetroleo extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected static function booted()
    {
        static::saved(function () {
            app(\App\Services\ProrrateoCombustibleService::class)->recalcularTodos();
        });
    }
}
