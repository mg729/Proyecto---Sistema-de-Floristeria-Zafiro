<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

use App\Models\CategoriaInsumo;
use App\Models\Insumo;
use App\Models\RecetaItem;
use App\Models\VarianteArreglo;

class RecetaItemSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categorias = CategoriaInsumo::all()->keyBy('slug');

        $bases = Insumo::where('categoria_insumo_id', $categorias->get('bases')?->id)->orderBy('id')->get();
        $flores = Insumo::where('categoria_insumo_id', $categorias->get('flores')?->id)->orderBy('id')->get();
        $follajes = Insumo::where('categoria_insumo_id', $categorias->get('follajes')?->id)->orderBy('id')->get();
        $complementos = Insumo::where('categoria_insumo_id', $categorias->get('complementos')?->id)->orderBy('id')->get();

        if ($bases->isEmpty() || $flores->isEmpty() || $follajes->isEmpty()) {
            $this->command->warn('RecetaItemSeeder: faltan bases, flores o follajes. Se salta.');
            return;
        }

        $variantes = VarianteArreglo::with('tamano')->orderBy('id')->get();

        foreach ($variantes as $idxVariante => $variante) {
            RecetaItem::where('variante_arreglo_id', $variante->id)->delete();

            $nombreTamano = mb_strtolower($variante->tamano->nombre ?? '');
            $factor = match (true) {
                str_contains($nombreTamano, 'deluxe') => 1.75,
                str_contains($nombreTamano, 'premium') => 1.35,
                default => 1.00,
            };

            $usados = [];

            // 1. Base obligatoria
            $base = $bases[$idxVariante % $bases->count()];
            $this->agregarItem($variante->id, $base->id, 1, $usados);

            // 2. Dos flores distintas
            $flor1 = $flores[$idxVariante % $flores->count()];
            $this->agregarItem($variante->id, $flor1->id, max(1, round(6 * $factor, 2)), $usados);

            if ($flores->count() > 1) {
                $flor2 = $flores[($idxVariante + 1) % $flores->count()];
                $this->agregarItem($variante->id, $flor2->id, max(1, round(4 * $factor, 2)), $usados);
            }

            // 3. Follaje
            $follaje = $follajes[$idxVariante % $follajes->count()];
            $this->agregarItem($variante->id, $follaje->id, max(1, round(3 * $factor, 2)), $usados);

            // 4. Complemento en variantes alternas
            if ($complementos->isNotEmpty() && ($idxVariante % 2 === 1)) {
                $complemento = $complementos[$idxVariante % $complementos->count()];
                $this->agregarItem($variante->id, $complemento->id, max(1, round(1 * $factor, 2)), $usados);
            }
        }
    }

    private function agregarItem(int $varianteId, int $insumoId, float $cantidad, array &$usados): void
    {
        if (in_array($insumoId, $usados, true)) {
            return;
        }

        $usados[] = $insumoId;

        RecetaItem::create([
            'variante_arreglo_id' => $varianteId,
            'insumo_id' => $insumoId,
            'cantidad' => $cantidad,
        ]);
    }
}
