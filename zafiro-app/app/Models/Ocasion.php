<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ocasion extends Model
{
    protected $table = 'ocasiones';

    protected $fillable = [
                    'nombre',
                    'descripcion',
                    'mes_inicio',
                    'mes_fin',
                    'color_hex',
                    'orden',
                    'activo',
    ];

    protected function casts(): array
    {
        return [
            'es_temporada' => 'boolean',
            'activo' => 'boolean',
        ];
    }

    public function arreglos()
    {
        return $this->belongsToMany(Arreglo::class, 'arreglo_ocasion', 'ocasion_id', 'arreglo_id');
    }
}
