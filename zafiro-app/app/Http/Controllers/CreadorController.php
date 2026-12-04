<?php

namespace App\Http\Controllers;

use App\Models\Arreglo;
use App\Models\Insumo;
use App\Models\PlantillaTarjeta;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

class CreadorController extends Controller
{
    public function catalogo()
    {
        $insumos = Insumo::query()
            ->where('activo', true)
            ->where('visible_en_creador', true)
            ->whereHas('categoria', fn ($q) => $q->whereBetween('paso_creador', [1, 4]))
            ->with([
                'categoria:id,nombre,slug,paso_creador',
                'modelo3d:id,nombre,tipo_geometria,clave_procedural,archivo,escala,altura_cm,activo',
                'detalleBase.formatoArreglo:id,nombre,slug',
            ])
            ->orderBy('nombre')
            ->get()
            ->map(fn (Insumo $insumo) => [
                'id' => $insumo->id,
                'sku' => $insumo->sku,
                'nombre' => $insumo->nombre,
                'descripcion' => $insumo->descripcion,
                'color_nombre' => $insumo->color_nombre,
                'color_hex' => $insumo->color_hex,
                'precio' => (float) $insumo->precio_componente,
                'max_por_diseno' => $insumo->max_por_diseno,
                'imagen' => $insumo->imagen ? Storage::disk('public')->url($insumo->imagen) : null,
                'paso' => $insumo->categoria->paso_creador,
                'categoria' => $insumo->categoria->slug,
                'modelo' => $insumo->modelo3d ? [
                    'id' => $insumo->modelo3d->id,
                    'nombre' => $insumo->modelo3d->nombre,
                    'tipo_geometria' => $insumo->modelo3d->tipo_geometria,
                    'clave_procedural' => $insumo->modelo3d->clave_procedural,
                    'archivo' => $insumo->modelo3d->archivo ? Storage::disk('public')->url($insumo->modelo3d->archivo) : null,
                    'escala' => (float) $insumo->modelo3d->escala,
                    'altura_cm' => $insumo->modelo3d->altura_cm !== null ? (float) $insumo->modelo3d->altura_cm : null,
                    'activo' => (bool) $insumo->modelo3d->activo,
                ] : null,
                // Solo las bases tienen detalles_base
                'detalle_base' => $insumo->detalleBase ? [
                    'formato' => $insumo->detalleBase->formatoArreglo?->slug,
                    'formato_nombre' => $insumo->detalleBase->formatoArreglo?->nombre,
                    'material' => $insumo->detalleBase->material,
                    'capacidad_min_tallos' => $insumo->detalleBase->capacidad_min_tallos,
                    'capacidad_max_tallos' => $insumo->detalleBase->capacidad_max_tallos,
                    'diametro_apertura_cm' => (float) $insumo->detalleBase->diametro_apertura_cm,
                    'altura_cm' => (float) $insumo->detalleBase->altura_cm,
                ] : null,
            ]);

        return response()->json(['datos' => [
            'bases' => $insumos->where('paso', 1)->values(),     
            'flores' => $insumos->where('paso', 2)->values(),        
            'follajes' => $insumos->where('paso', 3)->values(),      
            'complementos' => $insumos->where('paso', 4)->values(),  
            'plantillas' => $this->plantillas(),
            'sugeridos' => $this->sugeridos($insumos),
        ]]);
    }
    private function plantillas(): Collection
    {
        return PlantillaTarjeta::query()
            ->where('activo', true)
            ->with('ocasion:id,nombre')
            ->orderBy('nombre')
            ->get()
            ->map(fn (PlantillaTarjeta $plantilla) => [
                'id' => $plantilla->id,
                'nombre' => $plantilla->nombre,
                'ocasion' => $plantilla->ocasion?->nombre,
                'fuente' => $plantilla->fuente,
                'color_texto' => $plantilla->color_texto,
                'imagen_fondo' => $plantilla->imagen_fondo ? Storage::disk('public')->url($plantilla->imagen_fondo) : null,
            ])
            ->values();
    }
    private function sugeridos(Collection $insumos): Collection
    {
        $pasoPorInsumo = $insumos->pluck('paso', 'id');

        return Arreglo::query()
            ->where('activo', true)
            ->with(['variantes' => fn ($q) => $q->where('activo', true)->with([
                'tamano:id,nombre,orden',
                'recetaItems:id,variante_arreglo_id,insumo_id,cantidad',
            ])])
            ->orderByDesc('destacado')
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'destacado'])
            ->flatMap(fn (Arreglo $arreglo) => $arreglo->variantes
                ->sortBy(fn ($variante) => $variante->tamano?->orden ?? 0)
                ->map(function ($variante) use ($arreglo, $pasoPorInsumo) {
                    $items = $variante->recetaItems
                        ->filter(fn ($item) => $pasoPorInsumo->has($item->insumo_id))
                        ->map(fn ($item) => [
                            'id' => $item->insumo_id,
                            'paso' => $pasoPorInsumo[$item->insumo_id],
                            'cantidad' => max(1, (int) round((float) $item->cantidad)),
                        ])
                        ->values();

                    return [
                        'nombre' => $arreglo->nombre,
                        'tamano' => $variante->tamano?->nombre,
                        'base_id' => $items->firstWhere('paso', 1)['id'] ?? null,
                        'items' => $items->where('paso', '>', 1)->values(),
                    ];
                }))
            ->filter(fn ($sugerido) => $sugerido['items']->isNotEmpty())
            ->values();
    }
}
