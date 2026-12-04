<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Entrega extends Model
{
    protected $table = 'entregas';

    protected $fillable = [
        'pedido_id', 'tipo', 'zona_id', 'turno_entrega_id', 'fecha_entrega',
        'nombre_destinatario', 'telefono_destinatario', 'direccion_entrega', 'referencias',
        'es_sorpresa', 'repartidor_id', 'fecha_hora_salida', 'fecha_hora_entrega',
        'recibido_por', 'foto_evidencia', 'observaciones',
    ];

    protected function casts(): array
    {
        return [
            'fecha_entrega' => 'date',
            'es_sorpresa' => 'boolean',
            'fecha_hora_salida' => 'datetime',
            'fecha_hora_entrega' => 'datetime',
        ];
    }

    public function pedido(): BelongsTo
    {
        return $this->belongsTo(Pedido::class, 'pedido_id');
    }

    public function zona(): BelongsTo
    {
        return $this->belongsTo(Zona::class, 'zona_id');
    }

    public function turno(): BelongsTo
    {
        return $this->belongsTo(TurnoEntrega::class, 'turno_entrega_id');
    }

    public function repartidor(): BelongsTo
    {
        return $this->belongsTo(Empleado::class, 'repartidor_id');
    }
}
