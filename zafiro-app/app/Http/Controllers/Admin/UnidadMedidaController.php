<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UnidadMedidaRequest;
use App\Models\UnidadMedida;
use Illuminate\Http\Request;

class UnidadMedidaController extends Controller
{
    // La vista se carga normal; la tabla la llena JS pidiendo este mismo metodo en JSON
    public function index(Request $request)
    {
        if (! $request->wantsJson()) {
            return view('taller.unidades.index');
        }

        $unidades = UnidadMedida::withCount('insumos')->orderBy('nombre')->get();

        return response()->json(['datos' => $unidades]);
    }

    public function store(UnidadMedidaRequest $request)
    {
        $unidad = UnidadMedida::create($request->validated());
        $unidad->loadCount('insumos');

        return response()->json(['mensaje' => 'Unidad creada.', 'datos' => $unidad], 201);
    }

    public function update(UnidadMedidaRequest $request, UnidadMedida $unidad)
    {
        $unidad->update($request->validated());
        $unidad->loadCount('insumos');

        return response()->json(['mensaje' => 'Unidad actualizada.', 'datos' => $unidad]);
    }

    public function destroy(UnidadMedida $unidad)
    {
        // La llave foranea es restrict: no se puede borrar una unidad que usan los insumos
        if ($unidad->insumos()->exists()) {
            return response()->json(['mensaje' => 'No se puede eliminar: hay insumos que usan esta unidad.'], 409);
        }

        $unidad->delete();

        return response()->json(['mensaje' => 'Unidad eliminada.']);
    }
}
