<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TiendaTurno extends Model
{
    protected $table = 'tienda_turno';
    protected $guarded = [];

    public function tienda()
    {
        return $this->belongsTo(Tienda::class, 'tienda_id');
    }

    public function turno()
    {
        return $this->belongsTo(TurnoEntrega::class, 'turno_entrega_id');
    }
}
