<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Zona extends Model
{
    protected $table = 'zonas';
    protected $guarded = [];

    public function municipio()
    {
        return $this->belongsTo(Municipio::class, 'municipio_id');
    }

    public function tarifas()
    {
        return $this->hasMany(TarifaEnvio::class, 'zona_id');
    }
}
