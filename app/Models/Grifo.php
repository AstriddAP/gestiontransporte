<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Grifo extends Model
{
    use HasFactory;

    protected $table = 'grifos';

    protected $guarded = [];

    protected $casts = [
        'precio_referencial' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope('no_eliminados', function (Builder $builder) {
            $builder->where($builder->getModel()->getTable() . '.estado', '!=', '*');
        });

        static::creating(function (Grifo $grifo) {
            if (empty($grifo->empresa_id)) {
                $grifo->empresa_id = auth()->user()?->empresa_id ?? 1;
            }
        });
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }
}
