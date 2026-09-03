<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Cisterna extends Model
{
    use HasFactory;

    protected $fillable = [
        'vehiculo_id',
        'placa',
        'estado_operativo',
    ];

    // Una cisterna pertenece a un vehículo tracto
    public function vehiculo()
    {
        return $this->belongsTo(Vehiculo::class);
    }
}