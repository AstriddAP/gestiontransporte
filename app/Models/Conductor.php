<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Conductor extends Model
{
    use HasFactory;

    protected $table = 'conductores'; // Especificamos la tabla en español

    protected $fillable = [
        'user_id',
        'vehiculo_id',
        'dni',
        'nombres_apellidos',
        'estado',
    ];

    // Un conductor tiene asignado un vehículo
    public function vehiculo()
    {
        return $this->belongsTo(Vehiculo::class);
    }

    // Un conductor está vinculado a un usuario de acceso (para que inicie sesión)
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}