<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExcepcionAgenda extends Model
{
    protected $table = 'excepciones_agenda';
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
