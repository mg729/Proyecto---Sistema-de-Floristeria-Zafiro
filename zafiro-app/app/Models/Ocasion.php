<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ocasion extends Model
{
    protected $table = 'ocasiones';

    protected $fillable = [
        'nombre',
        'slug',
        'descripcion',
        'imagen_banner',
        'color_hex',
        'es_temporada',
        'mes_inicio',
        'mes_fin',
        'orden',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'es_temporada' => 'boolean',
            'activo' => 'boolean',
            'mes_inicio' => 'integer',
            'mes_fin' => 'integer',
            'orden' => 'integer',
        ];
    }

    public function arreglos()
    {
        return $this->belongsToMany(Arreglo::class, 'arreglo_ocasion', 'ocasion_id', 'arreglo_id');
    }
}
