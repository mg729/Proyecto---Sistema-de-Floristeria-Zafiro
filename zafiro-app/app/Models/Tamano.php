<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tamano extends Model
{
    protected $table = 'tamanos';

    protected $fillable = [
        'nombre',
        'orden',
        'descripcion',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
            'orden' => 'integer',
        ];
    }

    public function variantes()
    {
        return $this->hasMany(VarianteArreglo::class, 'tamano_id');
    }
}
