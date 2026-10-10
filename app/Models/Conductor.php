<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Conductor extends Model
{
    use HasFactory;

    protected $table = 'conductores';
    protected $guarded = [];

    protected $appends = [
        'nombres_apellidos',
    ];

    public function getNombresApellidosAttribute(): string
    {
        return trim("{$this->nombres} {$this->apellidos}");
    }

    protected static function booted(): void
    {
        static::addGlobalScope('no_eliminados', function (Builder $builder) {
            $builder->where($builder->getModel()->getTable() . '.estado', '!=', '*');
        });

        static::creating(function (Conductor $conductor) {
            if (empty($conductor->empresa_id)) {
                $conductor->empresa_id = auth()->user()?->empresa_id ?? 1;
            }
        });
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function vehiculo(): BelongsTo
    {
        return $this->belongsTo(Vehiculo::class);
    }

    public function cisterna(): BelongsTo
    {
        return $this->belongsTo(Cisterna::class);
    }

    public function viajes(): HasMany
    {
        return $this->hasMany(Viaje::class);
    }
}
