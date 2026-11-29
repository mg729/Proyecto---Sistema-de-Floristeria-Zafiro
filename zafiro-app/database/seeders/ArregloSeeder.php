<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

use App\Models\Arreglo;
use App\Models\FormatoArreglo;
use App\Models\Ocasion;

class ArregloSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $faker = fake('es_ES');

        $formatos = FormatoArreglo::where('activo', true)->get()->keyBy('slug');
        $ocasionesIds = Ocasion::where('activo', true)->pluck('id')->all();

        $dirImagenes = database_path('seeders/imagenes/arreglos');
        $archivos = File::exists($dirImagenes)
            ? collect(File::files($dirImagenes))
                ->filter(fn ($f) => in_array(strtolower($f->getExtension()), ['jpg', 'jpeg', 'png', 'webp']))
                ->values()
            : collect();

        $catalogo = [
            ['nombre' => 'Pasión Carmesí', 'formato' => 'ramo', 'destacado' => true],
            ['nombre' => 'Brisa de Primavera', 'formato' => 'jarron', 'destacado' => true],
            ['nombre' => 'Sombrerera Imperial', 'formato' => 'caja-sombrerera', 'destacado' => true],
            ['nombre' => 'Encanto del Jardín', 'formato' => 'canasta', 'destacado' => true],
            ['nombre' => 'Aurora Dorada', 'formato' => 'centro-de-mesa', 'destacado' => true],
            ['nombre' => 'Suspiro de Rosas', 'formato' => 'ramo', 'destacado' => true],
            ['nombre' => 'Elegancia Silvestre', 'formato' => 'jarron', 'destacado' => false],
            ['nombre' => 'Dulce Celebración', 'formato' => 'caja-sombrerera', 'destacado' => false],
            ['nombre' => 'Tarde en el Valle', 'formato' => 'canasta', 'destacado' => false],
            ['nombre' => 'Esencia Clásica', 'formato' => 'centro-de-mesa', 'destacado' => false],
            ['nombre' => 'Ternura Pura', 'formato' => 'ramo', 'destacado' => false],
            ['nombre' => 'Refugio de Paz', 'formato' => 'jarron', 'destacado' => false],
            ['nombre' => 'Cautiverio Floral', 'formato' => 'caja-sombrerera', 'destacado' => false],
            ['nombre' => 'Canasta del Alba', 'formato' => 'canasta', 'destacado' => false],
            ['nombre' => 'Mesa de Gala', 'formato' => 'centro-de-mesa', 'destacado' => false],
            ['nombre' => 'Ramo Corazón', 'formato' => 'ramo', 'destacado' => false],
            ['nombre' => 'Jarrón Cristalino', 'formato' => 'jarron', 'destacado' => false],
            ['nombre' => 'Sombrerera Rubí', 'formato' => 'caja-sombrerera', 'destacado' => false],
            ['nombre' => 'Canasta Serenidad', 'formato' => 'canasta', 'destacado' => false],
            ['nombre' => 'Centro Armonía', 'formato' => 'centro-de-mesa', 'destacado' => false],
            ['nombre' => 'Bouquet Amanecer', 'formato' => 'ramo', 'destacado' => false],
            ['nombre' => 'Jarrón Botánico', 'formato' => 'jarron', 'destacado' => false],
            ['nombre' => 'Sombrerera Perla', 'formato' => 'caja-sombrerera', 'destacado' => false],
            ['nombre' => 'Canasta Festiva', 'formato' => 'canasta', 'destacado' => false],
            ['nombre' => 'Centro Esplendor', 'formato' => 'centro-de-mesa', 'destacado' => false],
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

            // 1 a 3 ocasiones por arreglo en arreglo_ocasion
            $numOcasiones = ($idx % 3) + 1;
            $ocasionesElegidas = collect($ocasionesIds)->shuffle()->take($numOcasiones)->values()->all();
            $arreglo->ocasiones()->sync($ocasionesElegidas);

            // 1 o 2 imágenes en arreglo_imagenes
            $arreglo->imagenes()->delete();
            $numFotos = ($idx % 2 === 0) ? 2 : 1;

            for ($f = 0; $f < $numFotos; $f++) {
                $ext = 'webp';
                $bytes = '';

                if ($archivos->isNotEmpty()) {
                    $archivo = $archivos[($idx + $f) % $archivos->count()];
                    $ext = strtolower($archivo->getExtension()) ?: 'webp';
                    $bytes = file_get_contents($archivo->getRealPath());
                } else {
                    $bytes = base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7');
                    $ext = 'gif';
                }

                $ruta = 'arreglos/' . Str::uuid() . '.' . $ext;
                Storage::disk('public')->put($ruta, $bytes);

                $arreglo->imagenes()->create([
                    'ruta' => $ruta,
                    'texto_alternativo' => Str::limit($arreglo->nombre . ' - vista ' . ($f + 1), 150, ''),
                    'orden' => $f + 1,
                ]);
            }
        }
    }
}
