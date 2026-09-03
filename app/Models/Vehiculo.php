<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Vehiculo extends Model
{
    use HasFactory;

    protected $fillable = [
        'placa',
        'modelo',
        'estado_operativo',
    ];

    // Un vehículo puede tener varias cisternas a lo largo del tiempo
    public function cisternas()
    {
        return $this->hasMany(Cisterna::class);
    }

    // Un vehículo puede ser manejado por varios conductores (turnos o cambios)
    public function conductores()
    {
        return $this->hasMany(Conductor::class);
    }
}