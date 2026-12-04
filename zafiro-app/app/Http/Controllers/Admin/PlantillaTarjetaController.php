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
        $plantillas = PlantillaTarjeta::with('ocasion:id,nombre')->orderBy('nombre')->paginate(10);

        if ($request->wantsJson()) {
            return response()->json(['datos' => $plantillas]);
        }

        $ocasiones = Ocasion::where('activo', true)->orderBy('nombre')->get(['id', 'nombre']);

        return view('admin.plantillas.index', compact('plantillas', 'ocasiones'));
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