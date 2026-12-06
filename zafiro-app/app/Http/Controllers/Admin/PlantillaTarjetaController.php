<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\PlantillaTarjetaRequest;
use App\Models\Ocasion;
use App\Models\PlantillaTarjeta;
use Illuminate\Http\Request;

class PlantillaTarjetaController extends Controller
{
            public function index(Request $request)
    {
        $buscar = trim((string) $request->query('buscar', ''));
        $estado = (string) $request->query('estado', '');

        $plantillas = PlantillaTarjeta::with('ocasion:id,nombre')
            ->when($buscar !== '', function ($q) use ($buscar) {
                $like = '%' . mb_strtolower(addcslashes($buscar, '%_\\')) . '%';
                $q->where(fn ($q) => $q
                    ->whereRaw('LOWER(nombre) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(fuente) LIKE ?', [$like])
                    ->orWhereHas('ocasion', fn ($o) => $o->whereRaw('LOWER(nombre) LIKE ?', [$like])));
            })
            ->when($estado === 'activa', fn ($q) => $q->where('activo', true))
            ->when($estado === 'inactiva', fn ($q) => $q->where('activo', false))
            ->orderBy('nombre')
            ->paginate(10)
            ->withQueryString();

        if ($request->wantsJson()) {
            return response()->json(['datos' => $plantillas]);
        }

        $ocasiones = Ocasion::where('activo', true)->orderBy('nombre')->get(['id', 'nombre']);

        return view('admin.plantillas.index', compact('plantillas', 'ocasiones', 'buscar', 'estado'));
    }

    public function store(PlantillaTarjetaRequest $request)
    {
        $plantilla = PlantillaTarjeta::create($request->validated());

        return response()->json([
            'mensaje' => 'Plantilla creada correctamente.',
            'datos' => $plantilla->load('ocasion:id,nombre'),
        ], 201);
    }

    public function update(PlantillaTarjetaRequest $request, PlantillaTarjeta $plantilla)
    {
        $plantilla->update($request->validated());

        return response()->json([
            'mensaje' => 'Plantilla actualizada correctamente.',
            'datos' => $plantilla->load('ocasion:id,nombre'),
        ]);
    }

    public function destroy(PlantillaTarjeta $plantilla)
    {
        $plantilla->update(['activo' => false]);

        return response()->json(['mensaje' => 'Plantilla desactivada.', 'datos' => $plantilla]);
    }
}