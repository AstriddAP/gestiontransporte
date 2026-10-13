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

    protected static function booted(): void
    {
        static::addGlobalScope('no_eliminados', function (\Illuminate\Database\Eloquent\Builder $builder) {
            $builder->where('estado', '!=', '*');
        });
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'usuario_permiso', 'permiso_id', 'user_id');
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Rol::class, 'rol_permiso', 'permiso_id', 'rol_id');
    }
}
