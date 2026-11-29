<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FormatoArreglo extends Model
{
    protected $table = 'formatos_arreglo';

    protected $fillable = [
        'nombre',
        'slug',
        'descripcion',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
        ];
    }

    public function arreglos()
    {
        return $this->hasMany(Arreglo::class, 'formato_arreglo_id');
    }
}
