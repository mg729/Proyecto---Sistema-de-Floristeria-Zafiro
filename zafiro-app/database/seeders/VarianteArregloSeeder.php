<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

use App\Models\Arreglo;
use App\Models\Tamano;
use App\Models\VarianteArreglo;

class VarianteArregloSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $arreglos = Arreglo::orderBy('id')->get();
        $tamanos = Tamano::orderBy('orden')->get();

        $factoresPorNombre = [
            'estandar' => ['base' => 850.00, 'tag' => 'EST'],
            'premium' => ['base' => 1180.00, 'tag' => 'PRE'],
            'deluxe' => ['base' => 1590.00, 'tag' => 'DLX'],
        ];

        foreach ($arreglos as $idxArreglo => $arreglo) {
            foreach ($tamanos as $idxTamano => $tamano) {
                $clave = mb_strtolower(
                    str_replace(['á', 'é', 'í', 'ó', 'ú'], ['a', 'e', 'i', 'o', 'u'], trim($tamano->nombre))
                );

                $config = $factoresPorNombre[$clave] ?? [
                    'base' => 800.00 + ($idxTamano * 300.00),
                    'tag' => 'T' . ($idxTamano + 1),
                ];

                $precio = round($config['base'] + (($idxArreglo % 5) * 60.00), 2);
                $sku = sprintf('AR%03d-%s', $arreglo->id, $config['tag']); // máx. 30 chars, único

                VarianteArreglo::updateOrCreate(
                    [
                        'arreglo_id' => $arreglo->id,
                        'tamano_id' => $tamano->id,
                    ],
                    [
                        'sku' => $sku,
                        'precio' => $precio,
                        'activo' => true,
                    ]
                );
            }
        }
    }
}
