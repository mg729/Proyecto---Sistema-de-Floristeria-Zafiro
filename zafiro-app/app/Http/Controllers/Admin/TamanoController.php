<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\TamanoRequest;
use App\Models\Tamano;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TamanoController extends Controller
{
    public function pantalla(): View
    {
        return view('admin.tamanos.index');
    }

    public function index(Request $request): JsonResponse
    {
        $buscar = trim((string) $request->query('buscar'));

        $tamanos = Tamano::query()
            ->when($buscar !== '', function ($consulta) use ($buscar) {
                $patron = '%'.addcslashes($buscar, '%_\\').'%';
                $consulta->where(fn ($q) => $q->where('nombre', 'like', $patron)->orWhere('descripcion', 'like', $patron));
            })
            ->when($request->filled('activo'), fn ($consulta) => $consulta->where('activo', $request->boolean('activo')))
            ->orderBy('orden')
            ->orderBy('nombre')
            ->paginate(10);

        return response()->json([
            'tamanos' => $tamanos->getCollection()->map(fn (Tamano $tamano) => $this->formato($tamano)),
            'pagina' => $tamanos->currentPage(),
            'ultima_pagina' => $tamanos->lastPage(),
            'total' => $tamanos->total(),
        ]);
    }

    public function show(Tamano $tamano): JsonResponse
    {
        return response()->json($this->formato($tamano));
    }

    public function store(TamanoRequest $request): JsonResponse
    {
        $datos = $request->validated();
        $datos['orden'] = $datos['orden'] ?? 0;

        $tamano = Tamano::create($datos);

        return response()->json([
            'mensaje' => 'Tamaño registrado.',
            'tamano' => $this->formato($tamano),
        ], 201);
    }

    public function update(TamanoRequest $request, Tamano $tamano): JsonResponse
    {
        $datos = $request->validated();
        $datos['orden'] = $datos['orden'] ?? 0;
        $tamano->update($datos);

        return response()->json([
            'mensaje' => 'Tamaño actualizado.',
            'tamano' => $this->formato($tamano->fresh()),
        ]);
    }

    public function estado(Tamano $tamano): JsonResponse
    {
        $tamano->update(['activo' => ! $tamano->activo]);

        return response()->json([
            'mensaje' => $tamano->activo ? 'Tamaño activado.' : 'Tamaño desactivado.',
            'tamano' => $this->formato($tamano->fresh()),
        ]);
    }

    private function formato(Tamano $tamano): array
    {
        return [
            'id' => $tamano->id,
            'nombre' => $tamano->nombre,
            'orden' => $tamano->orden,
            'descripcion' => $tamano->descripcion,
            'activo' => (bool) $tamano->activo,
        ];
    }
}
