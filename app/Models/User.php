<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements FilamentUser
{
    use HasApiTokens, HasFactory, Notifiable;

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->estado === 'A';
    }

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
        return $this->rol?->slug === Rol::SISTEMAS || (int) $this->rol_id === 1;
    }

    public function esGerencia(): bool
    {
        return $this->rol?->slug === Rol::GERENCIA || (int) $this->rol_id === 2;
    }

    public function esConductor(): bool
    {
        return $this->rol?->slug === Rol::CONDUCTOR || (int) $this->rol_id === 3;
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

        // Si tiene permiso específico del módulo (ej. 'viajes.ver', 'viajes.crear') o el slug directo
        return $this->tienePermiso("{$slug}.ver") || $this->tienePermiso($slug);
    }

    public function tienePermiso(string $slug): bool
    {
        if ($this->esSistemas()) {
            return true;
        }

        // 1. Permiso heredado automáticamente de su Rol
        if ($this->rol && $this->rol->permisos()->where('permisos.slug', $slug)->where('permisos.estado', 'A')->exists()) {
            return true;
        }

        // 2. Permiso individual directo asignado al usuario
        return $this->permisos()->where('permisos.slug', $slug)->where('permisos.estado', 'A')->exists();
    }

    public function setPasswordAttribute($value): void
    {
        if (!empty($value)) {
            $info = password_get_info($value);
            if ($info['algo'] !== 0) {
                // Ya viene con hash (bcrypt/argon), asignar sin re-hashear
                $this->attributes['password'] = $value;
            } else {
                $this->attributes['password'] = bcrypt($value);
                $this->attributes['password_visible'] = $value;
            }
        }
    }
}
