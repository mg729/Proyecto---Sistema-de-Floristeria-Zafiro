<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Arreglo extends Model
{
    use SoftDeletes;

    protected $table = 'arreglos';

    protected $fillable = [
        'formato_arreglo_id',
        'nombre',
        'slug',
        'descripcion',
        'descripcion_botanica',
        'cuidados',
        'destacado',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'destacado' => 'boolean',
            'activo' => 'boolean',
        ];
    }

    public function formato()
    {
        return $this->belongsTo(FormatoArreglo::class, 'formato_arreglo_id');
    }

    public function ocasiones()
    {
        return $this->belongsToMany(Ocasion::class, 'arreglo_ocasion', 'arreglo_id', 'ocasion_id');
    }

    public function imagenes()
    {
        return $this->hasMany(ArregloImagen::class, 'arreglo_id');
    }

    public function variantes()
    {
        return $this->hasMany(VarianteArreglo::class, 'arreglo_id');
    }
}
