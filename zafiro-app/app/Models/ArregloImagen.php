<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ArregloImagen extends Model
{
    protected $table = 'arreglo_imagenes';

    protected $fillable = [
        'arreglo_id',
        'ruta',
        'texto_alternativo',
        'orden',
    ];

    public function arreglo()
    {
        return $this->belongsTo(Arreglo::class, 'arreglo_id');
    }
}
