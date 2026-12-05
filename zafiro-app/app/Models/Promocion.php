<?php

namespace App\Models;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Promocion extends Model
{
    protected $table = 'promociones';

    protected $fillable = [
        'tienda_id',
        'ocasion_id',
        'nombre',
        'descripcion',
        'tipo_descuento',
        'valor',
        'fecha_inicio',
        'fecha_fin',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'valor' => 'decimal:2',
            'fecha_inicio' => 'datetime',
            'fecha_fin' => 'datetime',
            'activo' => 'boolean',
        ];
    }

    protected function serializeDate(DateTimeInterface $date): string
    {
        return $date->format('Y-m-d H:i:s');
    }

    public function scopeVigentes(Builder $query): Builder
    {
        return $query->where('activo', true)
            ->where('fecha_inicio', '<=', now())
            ->where('fecha_fin', '>=', now());
    }
    public function scopeEstado(Builder $query, string $estado): Builder
    {
        return match ($estado) {
            'vigente' => $query->vigentes(),
            'programado' => $query->where('activo', true)->where('fecha_inicio', '>', now()),
            'vencido' => $query->where('activo', true)->where('fecha_fin', '<', now()),
            'inactivo' => $query->where('activo', false),
            default => $query,
        };
    }
   
    public function tienda(): BelongsTo
    {
        return $this->belongsTo(Tienda::class, 'tienda_id');
    }

    public function ocasion(): BelongsTo
    {
        return $this->belongsTo(Ocasion::class, 'ocasion_id');
    }

    public function arreglos(): BelongsToMany
    {
        return $this->belongsToMany(Arreglo::class, 'arreglo_promocion', 'promocion_id', 'arreglo_id');
    }
}