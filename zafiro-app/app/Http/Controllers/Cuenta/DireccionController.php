<?php

namespace App\Http\Controllers\Cuenta;

use App\Http\Controllers\Controller;
use App\Http\Requests\DireccionRequest;
use App\Models\Cliente;
use App\Models\Direccion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DireccionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json(['direcciones' => $this->direcciones($request->user()->cliente)]);
    }

    public function store(DireccionRequest $request): JsonResponse
    {
        $cliente = $request->user()->cliente;

        DB::transaction(function () use ($request, $cliente) {
            $principal = ! $cliente->direcciones()->exists() || $request->boolean('es_principal');

            if ($principal) {
                $cliente->direcciones()->update(['es_principal' => false]);
            }

            $cliente->direcciones()->create([
                ...$this->datos($request),
                'es_principal' => $principal,
            ]);
        });

        return response()->json([
            'mensaje' => 'Dirección agregada.',
            'direcciones' => $this->direcciones($cliente),
        ], 201);
    }

    public function update(DireccionRequest $request, Direccion $direccion): JsonResponse
    {
        $cliente = $this->duenoDe($request, $direccion);

        DB::transaction(function () use ($request, $direccion, $cliente) {
            if ($request->boolean('es_principal')) {
                $cliente->direcciones()->update(['es_principal' => false]);
            }

            $direccion->update([
                ...$this->datos($request),
                'es_principal' => $request->boolean('es_principal') || $direccion->es_principal,
            ]);
        });

        return response()->json([
            'mensaje' => 'Dirección actualizada.',
            'direcciones' => $this->direcciones($cliente),
        ]);
    }

    public function principal(Request $request, Direccion $direccion): JsonResponse
    {
        $cliente = $this->duenoDe($request, $direccion);

        DB::transaction(function () use ($direccion, $cliente) {
            $cliente->direcciones()->update(['es_principal' => false]);
            $direccion->update(['es_principal' => true]);
        });

        return response()->json([
            'mensaje' => "«{$direccion->alias}» es ahora tu dirección principal.",
            'direcciones' => $this->direcciones($cliente),
        ]);
    }

    public function destroy(Request $request, Direccion $direccion): JsonResponse
    {
        $cliente = $this->duenoDe($request, $direccion);

        DB::transaction(function () use ($direccion, $cliente) {
            $eraPrincipal = $direccion->es_principal;
            $direccion->delete();

            if ($eraPrincipal) {
                $cliente->direcciones()->orderBy('id')->first()?->update(['es_principal' => true]);
            }
        });

        return response()->json([
            'mensaje' => 'Dirección eliminada.',
            'direcciones' => $this->direcciones($cliente),
        ]);
    }

    private function duenoDe(Request $request, Direccion $direccion): Cliente
    {
        $cliente = $request->user()->cliente;

        abort_unless((int) $direccion->cliente_id === (int) $cliente->id, 404);

        return $cliente;
    }

    private function datos(DireccionRequest $request): array
    {
        return $request->only(['alias', 'zona_id', 'nombre_contacto', 'telefono_contacto', 'direccion_exacta', 'referencias']);
    }

    private function direcciones(Cliente $cliente): array
    {
        return $cliente->direcciones()
            ->with('zona.municipio')
            ->orderByDesc('es_principal')
            ->orderBy('alias')
            ->get()
            ->map(fn (Direccion $direccion) => [
                'id' => $direccion->id,
                'alias' => $direccion->alias,
                'zona_id' => $direccion->zona_id,
                'zona' => $direccion->zona->nombre,
                'municipio' => $direccion->zona->municipio->nombre,
                'nombre_contacto' => $direccion->nombre_contacto,
                'telefono_contacto' => $direccion->telefono_contacto,
                'direccion_exacta' => $direccion->direccion_exacta,
                'referencias' => $direccion->referencias,
                'es_principal' => $direccion->es_principal,
            ])
            ->all();
    }
}