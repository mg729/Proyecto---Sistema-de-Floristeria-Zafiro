<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TurnoEntrega extends Model
{
    protected $table = 'turnos_entrega';
    protected $guarded = [];

    public function cupos()
    {
        return $this->hasMany(TiendaTurno::class, 'turno_entrega_id');
    }
}
