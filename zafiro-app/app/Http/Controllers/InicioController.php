<?php

namespace App\Http\Controllers;

use App\Models\Arreglo;
use App\Models\Empresa;
use App\Models\Ocasion;
use App\Models\Promocion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InicioController extends Controller
{
    public function index(): View
    {
        $arreglos = Arreglo::query()
            ->with([
                'imagenes' => fn ($q) => $q->orderBy('orden'),
                'formato',
                'ocasiones' => fn ($q) => $q->where('activo', true)->orderBy('orden'),
                'variantes' => fn ($q) => $q->where('activo', true),
            ])
            ->where('activo', true)
            ->orderByDesc('destacado')
            ->latest()
            ->take(6)
            ->get();

        $ocasionIds = $arreglos->flatMap->ocasiones->pluck('id')->unique();
        $ocasiones = Ocasion::where('activo', true)
            ->whereIn('id', $ocasionIds)
            ->orderBy('orden')
            ->get();

        $categoriasInicio = $this->categoriasPorOcasiones();
        $empresa = Empresa::where('activo', true)->first();

        $promociones = Promocion::vigentes()
            ->with(['tienda:id,codigo,nombre', 'ocasion:id,nombre', 'arreglos:id,nombre'])
            ->orderBy('fecha_fin')
            ->get();

        return view('pages.inicio', compact('arreglos', 'ocasiones', 'categoriasInicio', 'empresa', 'promociones'));
    }

    public function categorias(Request $request): JsonResponse
    {
        $slug = (string) $request->query('ocasion', 'todos');

        $items = $slug === 'todos'
            ? $this->categoriasPorOcasiones()
            : $this->arreglosPorOcasion($slug);

        return response()->json(['items' => array_values($items)]);
    }

    private function categoriasPorOcasiones(): array
    {
        return Ocasion::where('activo', true)
            ->whereHas('arreglos', fn ($q) => $q->where('activo', true))
            ->with(['arreglos' => fn ($q) => $q->where('activo', true)->with(['imagenes' => fn ($iq) => $iq->orderBy('orden')])->orderByDesc('destacado')->latest()])
            ->orderBy('orden')
            ->take(3)
            ->get()
            ->map(function ($ocasion) {
                $imagen = $ocasion->arreglos->first()?->imagenes->first();

                return [
                    'etiqueta' => 'Ocasión',
                    'titulo' => $ocasion->nombre,
                    'descripcion' => $ocasion->descripcion ?: 'Arreglos pensados para esta ocasión especial.',
                    'imagen' => $imagen ? asset($imagen->ruta) : null,
                    'url' => route('catalogo', ['ocasion' => $ocasion->slug]),
                ];
            })
            ->values()
            ->all();
    }

    private function arreglosPorOcasion(string $slug): array
    {
        $ocasion = Ocasion::where('activo', true)->where('slug', $slug)->firstOrFail();

        return $ocasion->arreglos()
            ->where('activo', true)
            ->with(['imagenes' => fn ($q) => $q->orderBy('orden'), 'formato', 'variantes' => fn ($q) => $q->where('activo', true)])
            ->orderByDesc('destacado')
            ->latest()
            ->take(3)
            ->get()
            ->map(function ($arreglo) use ($ocasion) {
                $imagen = $arreglo->imagenes->first();
                $precio = $arreglo->variantes->min('precio');
                $detalle = $arreglo->formato?->nombre ? $arreglo->formato->nombre . ' · ' : '';
                $detalle .= 'Desde L ' . number_format((float) $precio, 2, '.', ',');

                return [
                    'etiqueta' => $ocasion->nombre,
                    'titulo' => $arreglo->nombre,
                    'descripcion' => $detalle,
                    'imagen' => $imagen ? asset($imagen->ruta) : null,
                    'url' => route('catalogo', ['ocasion' => $ocasion->slug]),
                ];
            })
            ->values()
            ->all();
    }
}
