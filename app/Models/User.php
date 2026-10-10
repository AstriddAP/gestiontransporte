<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'empresa_id',
        'rol_id',
        'name',
        'email',
        'password',
        'password_visible',
        'estado',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope('no_eliminados', function (\Illuminate\Database\Eloquent\Builder $builder) {
            $builder->where($builder->getModel()->getTable() . '.estado', '!=', '*');
        });
    }

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }

    public function rol(): BelongsTo
    {
        return $this->belongsTo(Rol::class);
    }

    public function modulos(): BelongsToMany
    {
        return $this->belongsToMany(Modulo::class, 'usuario_modulo', 'user_id', 'modulo_id')->withTimestamps();
    }

    public function permisos(): BelongsToMany
    {
        return $this->belongsToMany(Permiso::class, 'usuario_permiso', 'user_id', 'permiso_id')->withTimestamps();
    }

    public function conductor(): HasOne
    {
        return $this->hasOne(Conductor::class, 'user_id', 'id');
    }

    public function esSistemas(): bool
    {
        return (int) $this->rol_id === 1;
    }

    public function esGerencia(): bool
    {
        return (int) $this->rol_id === 2;
    }

    public function esConductor(): bool
    {
        return (int) $this->rol_id === 3;
    }

    public function getNombreMostrarAttribute(): string
    {
        if ($this->esConductor() && $this->conductor) {
            return $this->conductor->nombres_apellidos;
        }

        return $this->name;
    }

    public function tieneModulo(string $slug): bool
    {
        if ($this->esSistemas()) {
            return true;
        }

        return $this->modulos()->where('slug', $slug)->exists();
    }

    public function tienePermiso(string $slug): bool
    {
        if ($this->esSistemas()) {
            return true;
        }

        return $this->permisos()->where('slug', $slug)->exists();
    }

    public function setPasswordAttribute($value): void
    {
        if (!empty($value)) {
            $this->attributes['password'] = bcrypt($value);
            $this->attributes['password_visible'] = $value;
        }
    }
}
