<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GastoMaestranza extends Model
{
    use HasFactory;

    protected $guarded = [];

    public function vehiculo()
    {
        return $this->belongsTo(Vehiculo::class);
    }
}
