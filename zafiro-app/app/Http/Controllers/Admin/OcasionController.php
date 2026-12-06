<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\OcasionRequest;
use App\Models\Ocasion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class OcasionController extends Controller
{
    public function pantalla(): View
    {
        return view('admin.ocasiones.index');
    }

    public function index(Request $request): JsonResponse
    {
        $buscar = trim((string) $request->query('buscar'));

        $ocasiones = Ocasion::query()
            ->when($buscar !== '', function ($consulta) use ($buscar) {
                $patron = '%'.addcslashes($buscar, '%_\\').'%';
                $consulta->where(fn ($q) => $q->where('nombre', 'like', $patron)->orWhere('descripcion', 'like', $patron));
            })
            ->when($request->filled('activo'), fn ($consulta) => $consulta->where('activo', $request->boolean('activo')))
            ->orderBy('orden')
            ->orderBy('nombre')
            ->paginate(10);

        return response()->json([
            'ocasiones' => $ocasiones->getCollection()->map(fn (Ocasion $ocasion) => $this->formato($ocasion)),
            'pagina' => $ocasiones->currentPage(),
            'ultima_pagina' => $ocasiones->lastPage(),
            'total' => $ocasiones->total(),
        ]);
    }

    public function show(Ocasion $ocasion): JsonResponse
    {
        return response()->json($this->formato($ocasion));
    }

    public function store(OcasionRequest $request): JsonResponse
    {
        $ocasion = Ocasion::create($this->datos($request->validated()));

        return response()->json([
            'mensaje' => 'Ocasión registrada.',
            'ocasion' => $this->formato($ocasion),
        ], 201);
    }

    public function update(OcasionRequest $request, Ocasion $ocasion): JsonResponse
    {
        $ocasion->update($this->datos($request->validated()));

        return response()->json([
            'mensaje' => 'Ocasión actualizada.',
            'ocasion' => $this->formato($ocasion->fresh()),
        ]);
    }

    public function estado(Ocasion $ocasion): JsonResponse
    {
        $ocasion->update(['activo' => ! $ocasion->activo]);

        return response()->json([
            'mensaje' => $ocasion->activo ? 'Ocasión activada.' : 'Ocasión desactivada.',
            'ocasion' => $this->formato($ocasion->fresh()),
        ]);
    }

    private function datos(array $datos): array
    {
        $datos['slug'] = Str::slug($datos['nombre']);
        $datos['es_temporada'] = ! empty($datos['mes_inicio']) || ! empty($datos['mes_fin']);
        $datos['orden'] = $datos['orden'] ?? 0;

        return $datos;
    }

    private function formato(Ocasion $ocasion): array
    {
        return [
            'id' => $ocasion->id,
            'nombre' => $ocasion->nombre,
            'slug' => $ocasion->slug,
            'descripcion' => $ocasion->descripcion,
            'imagen_banner' => $ocasion->imagen_banner,
            'color_hex' => $ocasion->color_hex,
            'es_temporada' => (bool) $ocasion->es_temporada,
            'mes_inicio' => $ocasion->mes_inicio,
            'mes_fin' => $ocasion->mes_fin,
            'orden' => $ocasion->orden,
            'activo' => (bool) $ocasion->activo,
        ];
    }
}
