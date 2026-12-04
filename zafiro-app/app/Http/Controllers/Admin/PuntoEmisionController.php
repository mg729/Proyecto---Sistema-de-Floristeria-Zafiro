<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\PuntoEmisionRequest;
use App\Models\PuntoEmision;
use Illuminate\Http\JsonResponse;

class PuntoEmisionController extends Controller
{
    public function index(): JsonResponse
    {
        $puntos = PuntoEmision::with('tienda:id,nombre,codigo_establecimiento')
            ->orderBy('tienda_id')
            ->orderBy('codigo')
            ->get();

        return response()->json($puntos->map(fn ($punto) => $this->formato($punto)));
    }

    public function store(PuntoEmisionRequest $request): JsonResponse
    {
        $punto = PuntoEmision::create($request->validated() + ['activo' => true]);

        return response()->json([
            'mensaje' => 'Punto de emisión registrado.',
            'punto' => $this->formato($punto->load('tienda')),
        ], 201);
    }

    public function update(PuntoEmisionRequest $request, PuntoEmision $punto): JsonResponse
    {
        $punto->update($request->validated());

        return response()->json([
            'mensaje' => 'Punto de emisión actualizado.',
            'punto' => $this->formato($punto->load('tienda')),
        ]);
    }

    public function estado(PuntoEmision $punto): JsonResponse
    {
        $punto->update(['activo' => ! $punto->activo]);

        return response()->json([
            'mensaje' => $punto->activo ? 'Punto de emisión activado.' : 'Punto de emisión desactivado. Sus CAI ya no se usan para facturar.',
        ]);
    }

    private function formato(PuntoEmision $punto): array
    {
        return [
            'id' => $punto->id,
            'tienda_id' => $punto->tienda_id,
            'tienda' => $punto->tienda->nombre,
            'prefijo' => "{$punto->tienda->codigo_establecimiento}-{$punto->codigo}",
            'codigo' => $punto->codigo,
            'descripcion' => $punto->descripcion,
            'activo' => (bool) $punto->activo,
        ];
    }
}