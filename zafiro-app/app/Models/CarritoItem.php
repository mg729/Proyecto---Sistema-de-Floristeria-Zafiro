<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CarritoItem extends Model
{
    protected $table = 'carrito_items';
    protected $guarded = [];

    public function carrito()
    {
        return $this->belongsTo(Carrito::class, 'carrito_id');
    }

    public function variante()
    {
        return $this->belongsTo(VarianteArreglo::class, 'variante_arreglo_id');
    }

    public function diseno()
    {
        return $this->belongsTo(DisenoPersonalizado::class, 'diseno_personalizado_id');
    }

    public function plantillaTarjeta()
    {
        return $this->belongsTo(PlantillaTarjeta::class, 'plantilla_tarjeta_id');
    }
}
