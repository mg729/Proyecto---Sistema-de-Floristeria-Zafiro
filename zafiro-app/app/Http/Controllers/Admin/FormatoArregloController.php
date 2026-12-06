<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\FormatoArregloRequest;
use App\Models\FormatoArreglo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class FormatoArregloController extends Controller
{
    public function pantalla(): View
    {
        return view('admin.formatos-arreglo.index');
    }

    public function index(Request $request): JsonResponse
    {
        $buscar = trim((string) $request->query('buscar'));

        $formatos = FormatoArreglo::query()
            ->when($buscar !== '', function ($consulta) use ($buscar) {
                $patron = '%'.addcslashes($buscar, '%_\\').'%';
                $consulta->where(fn ($q) => $q->where('nombre', 'like', $patron)->orWhere('descripcion', 'like', $patron));
            })
            ->when($request->filled('activo'), fn ($consulta) => $consulta->where('activo', $request->boolean('activo')))
            ->orderBy('nombre')
            ->paginate(10);

        return response()->json([
            'formatos' => $formatos->getCollection()->map(fn (FormatoArreglo $formato) => $this->formato($formato)),
            'pagina' => $formatos->currentPage(),
            'ultima_pagina' => $formatos->lastPage(),
            'total' => $formatos->total(),
        ]);
    }

    public function show(FormatoArreglo $formato): JsonResponse
    {
        return response()->json($this->formato($formato));
    }

    public function store(FormatoArregloRequest $request): JsonResponse
    {
        $formato = FormatoArreglo::create($this->datos($request->validated()));

        return response()->json([
            'mensaje' => 'Formato registrado.',
            'formato' => $this->formato($formato),
        ], 201);
    }

    public function update(FormatoArregloRequest $request, FormatoArreglo $formato): JsonResponse
    {
        $formato->update($this->datos($request->validated()));

        return response()->json([
            'mensaje' => 'Formato actualizado.',
            'formato' => $this->formato($formato->fresh()),
        ]);
    }

    public function estado(FormatoArreglo $formato): JsonResponse
    {
        $formato->update(['activo' => ! $formato->activo]);

        return response()->json([
            'mensaje' => $formato->activo ? 'Formato activado.' : 'Formato desactivado.',
            'formato' => $this->formato($formato->fresh()),
        ]);
    }

    private function datos(array $datos): array
    {
        $datos['slug'] = Str::slug($datos['nombre']);

        return $datos;
    }

    private function formato(FormatoArreglo $formato): array
    {
        return [
            'id' => $formato->id,
            'nombre' => $formato->nombre,
            'slug' => $formato->slug,
            'descripcion' => $formato->descripcion,
            'activo' => (bool) $formato->activo,
        ];
    }
}
