<?php

namespace App\Http\Controllers;

use App\Models\Arreglo;
use App\Models\Ocasion;
use App\Models\Promocion;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogoController extends Controller
{
    public function index(Request $request): View
    {
        $promocion = null;

        $consulta = Arreglo::query()
            ->with([
                'imagenes' => fn ($q) => $q->orderBy('orden'),
                'formato',
                'ocasiones' => fn ($q) => $q->where('activo', true)->orderBy('orden'),
                'variantes' => fn ($q) => $q->where('activo', true),
            ])
            ->where('activo', true);

        if ($request->filled('promocion')) {
            $promocion = Promocion::with(['arreglos:id', 'ocasion:id,nombre', 'tienda:id,nombre'])
                ->findOrFail($request->integer('promocion'));

            if ($promocion->arreglos->isNotEmpty()) {
                $consulta->whereIn('id', $promocion->arreglos->pluck('id'));
            } elseif ($promocion->ocasion_id) {
                $consulta->whereHas('ocasiones', fn ($q) => $q->where('ocasiones.id', $promocion->ocasion_id));
            }
        }

        $arreglos = $consulta
            ->orderByDesc('destacado')
            ->latest()
            ->get();

        $ocasionIds = $arreglos->flatMap->ocasiones->pluck('id')->unique();
        $ocasiones = Ocasion::where('activo', true)
            ->whereIn('id', $ocasionIds)
            ->orderBy('orden')
            ->get();

        return view('pages.catalogo', compact('arreglos', 'ocasiones', 'promocion'));
    }
}
