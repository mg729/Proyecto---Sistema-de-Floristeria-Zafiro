<?php

namespace Database\Seeders;

use App\Models\Arreglo;
use App\Models\FormatoArreglo;
use App\Models\Ocasion;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class ArregloSeeder extends Seeder
{
    public function run(): void
    {
        $faker = fake('es_ES');

        $formatos = FormatoArreglo::where('activo', true)->get()->keyBy('slug');
        $ocasionesIds = Ocasion::where('activo', true)->pluck('id')->all();
        $dirImagenes = database_path('seeders/imagenes/arreglos');

        $catalogo = [
            ['nombre' => 'Pasión Carmesí', 'formato' => 'ramo', 'destacado' => true, 'imagenes' => ['pasion-carmesi-1.jpg', 'pasion-carmesi-2.jpg']],
            ['nombre' => 'Brisa de Primavera', 'formato' => 'jarron', 'destacado' => true, 'imagenes' => ['brisa-de-primavera-1.jpg']],
            ['nombre' => 'Sombrerera Imperial', 'formato' => 'caja-sombrerera', 'destacado' => true, 'imagenes' => ['sombrerera-imperial-1.jpg', 'sombrerera-imperial-2.jpg']],
            ['nombre' => 'Encanto del Jardín', 'formato' => 'canasta', 'destacado' => true, 'imagenes' => ['encanto-del-jardin-1.jpg']],
            ['nombre' => 'Aurora Dorada', 'formato' => 'centro-de-mesa', 'destacado' => true, 'imagenes' => ['aurora-dorada-1.jpg', 'aurora-dorada-2.jpg']],
            ['nombre' => 'Suspiro de Rosas', 'formato' => 'ramo', 'destacado' => true, 'imagenes' => ['suspiro-de-rosas-1.jpg']],
            ['nombre' => 'Elegancia Silvestre', 'formato' => 'jarron', 'destacado' => false, 'imagenes' => ['elegancia-silvestre-1.jpg', 'elegancia-silvestre-2.jpg']],
            ['nombre' => 'Dulce Celebración', 'formato' => 'caja-sombrerera', 'destacado' => false, 'imagenes' => ['dulce-celebracion-1.jpg']],
            ['nombre' => 'Tarde en el Valle', 'formato' => 'canasta', 'destacado' => false, 'imagenes' => ['tarde-en-el-valle-1.jpg', 'tarde-en-el-valle-2.jpg']],
            ['nombre' => 'Esencia Clásica', 'formato' => 'centro-de-mesa', 'destacado' => false, 'imagenes' => ['esencia-clasica-1.jpg']],
            ['nombre' => 'Ternura Pura', 'formato' => 'ramo', 'destacado' => false, 'imagenes' => ['ternura-pura-1.jpg', 'ternura-pura-2.jpg']],
            ['nombre' => 'Refugio de Paz', 'formato' => 'jarron', 'destacado' => false, 'imagenes' => ['refugio-de-paz-1.jpg']],
            ['nombre' => 'Cautiverio Floral', 'formato' => 'caja-sombrerera', 'destacado' => false, 'imagenes' => ['cautiverio-floral-1.jpg', 'cautiverio-floral-2.jpg']],
            ['nombre' => 'Canasta del Alba', 'formato' => 'canasta', 'destacado' => false, 'imagenes' => ['canasta-del-alba-1.jpg']],
            ['nombre' => 'Mesa de Gala', 'formato' => 'centro-de-mesa', 'destacado' => false, 'imagenes' => ['mesa-de-gala-1.jpg', 'mesa-de-gala-2.jpg']],
            ['nombre' => 'Ramo Corazón', 'formato' => 'ramo', 'destacado' => false, 'imagenes' => ['ramo-corazon-1.jpg']],
            ['nombre' => 'Jarrón Cristalino', 'formato' => 'jarron', 'destacado' => false, 'imagenes' => ['jarron-cristalino-1.jpg', 'jarron-cristalino-2.jpg']],
            ['nombre' => 'Sombrerera Rubí', 'formato' => 'caja-sombrerera', 'destacado' => false, 'imagenes' => ['sombrerera-rubi-1.jpg']],
            ['nombre' => 'Canasta Serenidad', 'formato' => 'canasta', 'destacado' => false, 'imagenes' => ['canasta-serenidad-1.jpg', 'canasta-serenidad-2.jpg']],
            ['nombre' => 'Centro Armonía', 'formato' => 'centro-de-mesa', 'destacado' => false, 'imagenes' => ['centro-armonia-1.jpg']],
            ['nombre' => 'Bouquet Amanecer', 'formato' => 'ramo', 'destacado' => false, 'imagenes' => ['bouquet-amanecer-1.jpg', 'bouquet-amanecer-2.jpg']],
            ['nombre' => 'Jarrón Botánico', 'formato' => 'jarron', 'destacado' => false, 'imagenes' => ['jarron-botanico-1.jpg']],
            ['nombre' => 'Sombrerera Perla', 'formato' => 'caja-sombrerera', 'destacado' => false, 'imagenes' => ['sombrerera-perla-1.jpg', 'sombrerera-perla-2.jpg']],
            ['nombre' => 'Canasta Festiva', 'formato' => 'canasta', 'destacado' => false, 'imagenes' => ['canasta-festiva-1.jpg']],
            ['nombre' => 'Centro Esplendor', 'formato' => 'centro-de-mesa', 'destacado' => false, 'imagenes' => ['centro-esplendor-1.jpg', 'centro-esplendor-2.jpg']],
        ];

        foreach ($catalogo as $idx => $item) {
            $formato = $formatos->get($item['formato']) ?? $formatos->first();
            $slug = Str::slug($item['nombre']);

            $arreglo = Arreglo::updateOrCreate(
                ['slug' => $slug],
                [
                    'formato_arreglo_id' => $formato->id,
                    'nombre' => $item['nombre'],
                    'descripcion' => $faker->paragraph(2),
                    'descripcion_botanica' => $faker->sentence(10),
                    'cuidados' => 'Mantener en lugar fresco, lejos de luz solar directa y cambiar el agua cada 2 días.',
                    'destacado' => $item['destacado'],
                    'activo' => true,
                ]
            );

            if ($arreglo->ocasiones()->count() === 0 && ! empty($ocasionesIds)) {
                $numOcasiones = ($idx % 3) + 1;
                $ocasionesElegidas = collect($ocasionesIds)->shuffle()->take($numOcasiones)->values()->all();
                $arreglo->ocasiones()->sync($ocasionesElegidas);
            }

            $this->sembrarImagenes($arreglo, $item['imagenes'], $dirImagenes);
        }
    }

    private function sembrarImagenes(Arreglo $arreglo, array $imagenes, string $dirImagenes): void
    {
        $destinoDir = public_path('arreglos');
        File::ensureDirectoryExists($destinoDir);

        $imagenesAnteriores = $arreglo->imagenes()->pluck('ruta')->all();
        $rutasNuevas = [];

        foreach ($imagenes as $orden => $nombreArchivo) {
            $origen = $dirImagenes.DIRECTORY_SEPARATOR.$nombreArchivo;
            if (! File::exists($origen)) {
                continue;
            }

            $ext = strtolower(pathinfo($nombreArchivo, PATHINFO_EXTENSION)) ?: 'jpg';
            $nombreDestino = Str::slug($arreglo->nombre).'-'.($orden + 1).'.'.$ext;
            $ruta = 'arreglos/'.$nombreDestino;
            File::copy($origen, $destinoDir.DIRECTORY_SEPARATOR.$nombreDestino);
            $rutasNuevas[] = $ruta;

            $arreglo->imagenes()->updateOrCreate(
                ['arreglo_id' => $arreglo->id, 'orden' => $orden + 1],
                [
                    'ruta' => $ruta,
                    'texto_alternativo' => Str::limit($arreglo->nombre.' - vista '.($orden + 1), 150, ''),
                ]
            );
        }

        $arreglo->imagenes()->whereNotIn('ruta', $rutasNuevas)->delete();

        foreach (array_diff($imagenesAnteriores, $rutasNuevas) as $rutaVieja) {
            if (! Str::startsWith($rutaVieja, 'arreglos/')) {
                continue;
            }

            foreach ([public_path($rutaVieja), storage_path($rutaVieja)] as $archivoViejo) {
                if (File::exists($archivoViejo)) {
                    File::delete($archivoViejo);
                }
            }
        }
    }
}
