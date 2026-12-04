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
}
