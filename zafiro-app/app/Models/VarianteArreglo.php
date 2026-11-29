<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VarianteArreglo extends Model
{
    protected $table = 'variantes_arreglo';

    protected $fillable = [
        'arreglo_id',
        'tamano_id',
        'sku',
        'precio',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'precio' => 'decimal:2',
            'activo' => 'boolean',
        ];
    }

    public function arreglo()
    {
        return $this->belongsTo(Arreglo::class, 'arreglo_id');
    }

    public function tamano()
    {
        return $this->belongsTo(Tamano::class, 'tamano_id');
    }

    public function recetaItems()
    {
        return $this->hasMany(RecetaItem::class, 'variante_arreglo_id');
    }
}
