<?php

namespace App\Models;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cupon extends Model
{
    protected $table = 'cupones';

    protected $fillable = [
        'tienda_id',
        'codigo',
        'descripcion',
        'tipo_descuento',
        'valor',
        'monto_minimo',
        'usos_maximos',
        'usos_por_cliente',
        'fecha_inicio',
        'fecha_fin',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'valor' => 'decimal:2',
            'monto_minimo' => 'decimal:2',
            'usos_maximos' => 'integer',
            'usos_por_cliente' => 'integer',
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

    public function pedidos(): HasMany
    {
        return $this->hasMany(Pedido::class, 'cupon_id');
    }
}