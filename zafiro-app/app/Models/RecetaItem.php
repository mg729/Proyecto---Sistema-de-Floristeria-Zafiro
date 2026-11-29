<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RecetaItem extends Model
{
    protected $table = 'receta_items';

    protected $fillable = [
        'variante_arreglo_id',
        'insumo_id',
        'cantidad',
    ];

    protected function casts(): array
    {
        return [
            'cantidad' => 'decimal:2',
        ];
    }

    public function variante()
    {
        return $this->belongsTo(VarianteArreglo::class, 'variante_arreglo_id');
    }

    public function insumo()
    {
        return $this->belongsTo(Insumo::class, 'insumo_id');
    }
}
