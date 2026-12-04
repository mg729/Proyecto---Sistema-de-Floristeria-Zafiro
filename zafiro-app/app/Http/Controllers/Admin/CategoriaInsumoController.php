<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CategoriaInsumoRequest;
use App\Models\CategoriaInsumo;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CategoriaInsumoController extends Controller
{
    public function index(Request $request)
    {
        if (! $request->wantsJson()) {
            return view('taller.categorias.index');
        }

        $categorias = CategoriaInsumo::withCount('insumos')->orderBy('orden')->orderBy('nombre')->get();

        return response()->json(['datos' => $categorias]);
    }

    public function store(CategoriaInsumoRequest $request)
    {
        $categoria = CategoriaInsumo::create($this->datos($request));
        $categoria->loadCount('insumos');

        return response()->json(['mensaje' => 'Categoría creada.', 'datos' => $categoria], 201);
    }

    public function update(CategoriaInsumoRequest $request, CategoriaInsumo $categoria)
    {
        $categoria->update($this->datos($request));
        $categoria->loadCount('insumos');

        return response()->json(['mensaje' => 'Categoría actualizada.', 'datos' => $categoria]);
    }

    public function destroy(CategoriaInsumo $categoria)
    {
        // La llave foránea es restrict: no se puede borrar una categoría que usan los insumos
        if ($categoria->insumos()->exists()) {
            return response()->json(['mensaje' => 'No se puede eliminar: hay insumos en esta categoría.'], 409);
        }

        $categoria->delete();

        return response()->json(['mensaje' => 'Categoría eliminada.']);
    }

    // El slug se arma del nombre; el orden vacío queda en 0
    private function datos(CategoriaInsumoRequest $request): array
    {
        $datos = $request->validated();
        $datos['slug'] = Str::slug($datos['nombre']);
        $datos['orden'] = $datos['orden'] ?? 0;

        return $datos;
    }
}
