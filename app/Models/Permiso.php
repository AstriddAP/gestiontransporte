<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Permiso extends Model
{
    use HasFactory;

    protected $table = 'permisos';

    protected $fillable = [
        'nombre',
        'slug',
        'estado',
    ];

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'usuario_permiso', 'permiso_id', 'user_id');
    }
}
