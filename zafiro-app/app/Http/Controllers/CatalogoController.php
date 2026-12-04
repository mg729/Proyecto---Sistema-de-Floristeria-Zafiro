<?php

namespace App\Http\Controllers;

use App\Models\Arreglo;
use App\Models\Ocasion;
use Illuminate\View\View;

class CatalogoController extends Controller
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
            ->get();

        $ocasionIds = $arreglos->flatMap->ocasiones->pluck('id')->unique();
        $ocasiones = Ocasion::where('activo', true)
            ->whereIn('id', $ocasionIds)
            ->orderBy('orden')
            ->get();

        return view('pages.catalogo', compact('arreglos', 'ocasiones'));
    }
}
