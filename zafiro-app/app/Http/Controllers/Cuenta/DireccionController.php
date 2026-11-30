<?php

namespace App\Http\Controllers\Cuenta;

use App\Http\Controllers\Controller;
use App\Http\Requests\DireccionRequest;
use App\Models\Direccion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DireccionController extends Controller
{
    public function listar(Request $request): JsonResponse
    {
        return response()->json(['direcciones' => $this->direcciones($request)]);
    }

    public function guardar(DireccionRequest $request): JsonResponse
    {
        $clienteId = $request->user()->cliente->id;

        DB::transaction(function () use ($request, $clienteId) {
            $esLaPrimera = ! Direccion::where('cliente_id', $clienteId)->exists();
            $principal = $esLaPrimera || $request->boolean('es_principal');

            if ($principal) {
                Direccion::where('cliente_id', $clienteId)->update(['es_principal' => false]);
            }

            Direccion::create([
                ...$this->datos($request),
                'cliente_id' => $clienteId,
                'es_principal' => $principal,
            ]);
        });

        return response()->json([
            'mensaje' => 'Dirección agregada.',
            'direcciones' => $this->direcciones($request),
        ], 201);
    }

    public function actualizar(DireccionRequest $request, Direccion $direccion): JsonResponse
    {
        $this->verificarDueno($request, $direccion);

        DB::transaction(function () use ($request, $direccion) {
            if ($request->boolean('es_principal')) {
                Direccion::where('cliente_id', $direccion->cliente_id)->update(['es_principal' => false]);
            }

            $direccion->update([
                ...$this->datos($request),
                'es_principal' => $request->boolean('es_principal') || $direccion->es_principal,
            ]);
        });

        return response()->json([
            'mensaje' => 'Dirección actualizada.',
            'direcciones' => $this->direcciones($request),
        ]);
    }

    public function hacerPrincipal(Request $request, Direccion $direccion): JsonResponse
    {
        $this->verificarDueno($request, $direccion);

        DB::transaction(function () use ($direccion) {
            Direccion::where('cliente_id', $direccion->cliente_id)->update(['es_principal' => false]);
            $direccion->update(['es_principal' => true]);
        });

        return response()->json([
            'mensaje' => "«{$direccion->alias}» es ahora tu dirección principal.",
            'direcciones' => $this->direcciones($request),
        ]);
    }

    public function eliminar(Request $request, Direccion $direccion): JsonResponse
    {
        $this->verificarDueno($request, $direccion);

        DB::transaction(function () use ($direccion) {
            $eraPrincipal = $direccion->es_principal;
            $direccion->delete();

            if ($eraPrincipal) {
                Direccion::where('cliente_id', $direccion->cliente_id)->orderBy('id')->first()?->update(['es_principal' => true]);
            }
        });

        return response()->json([
            'mensaje' => 'Dirección eliminada.',
            'direcciones' => $this->direcciones($request),
        ]);
    }

    private function verificarDueno(Request $request, Direccion $direccion): void
    {
        abort_unless((int) $direccion->cliente_id === (int) $request->user()->cliente->id, 404);
    }

    private function datos(DireccionRequest $request): array
    {
        return $request->only(['alias', 'zona_id', 'nombre_contacto', 'telefono_contacto', 'direccion_exacta', 'referencias']);
    }

    private function direcciones(Request $request): array
    {
        return DB::table('direcciones')
            ->join('zonas', 'zonas.id', '=', 'direcciones.zona_id')
            ->join('municipios', 'municipios.id', '=', 'zonas.municipio_id')
            ->where('direcciones.cliente_id', $request->user()->cliente->id)
            ->whereNull('direcciones.deleted_at')
            ->orderByDesc('direcciones.es_principal')
            ->orderBy('direcciones.alias')
            ->get([
                'direcciones.id',
                'direcciones.alias',
                'direcciones.zona_id',
                'zonas.nombre as zona',
                'municipios.nombre as municipio',
                'direcciones.nombre_contacto',
                'direcciones.telefono_contacto',
                'direcciones.direccion_exacta',
                'direcciones.referencias',
                'direcciones.es_principal',
            ])
            ->map(fn ($direccion) => [...(array) $direccion, 'es_principal' => (bool) $direccion->es_principal])
            ->all();
    }
}