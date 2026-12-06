<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PedidoItem extends Model
{
    protected $table = 'pedido_items';

    protected $fillable = [
        'pedido_id', 'variante_arreglo_id', 'diseno_personalizado_id', 'descripcion',
        'cantidad', 'precio_unitario', 'promocion_id', 'descuento', 'florista_id',
        'estado_preparacion', 'fecha_inicio_armado', 'fecha_fin_armado',
        'plantilla_tarjeta_id', 'dedicatoria_para', 'dedicatoria_mensaje', 'dedicatoria_firma',
    ];

    protected function casts(): array
    {
        return [
            'cantidad' => 'integer',
            'precio_unitario' => 'decimal:2',
            'descuento' => 'decimal:2',
            'fecha_inicio_armado' => 'datetime',
            'fecha_fin_armado' => 'datetime',
        ];
    }

    public function pedido(): BelongsTo
    {
        return $this->belongsTo(Pedido::class, 'pedido_id');
    }

    public function variante(): BelongsTo
    {
        return $this->belongsTo(VarianteArreglo::class, 'variante_arreglo_id');
    }

    public function diseno(): BelongsTo
    {
        return $this->belongsTo(DisenoPersonalizado::class, 'diseno_personalizado_id');
    }

    public function promocion(): BelongsTo
    {
        return $this->belongsTo(Promocion::class, 'promocion_id');
    }

    public function florista(): BelongsTo
    {
        return $this->belongsTo(Empleado::class, 'florista_id');
    }

    public function plantillaTarjeta(): BelongsTo
    {
        return $this->belongsTo(PlantillaTarjeta::class, 'plantilla_tarjeta_id');
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(MovimientoInventario::class, 'pedido_item_id');
    }
}
