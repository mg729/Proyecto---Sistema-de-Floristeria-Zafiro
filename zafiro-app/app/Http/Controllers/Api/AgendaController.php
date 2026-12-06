<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Tienda;
use App\Services\AgendaService;
use App\Services\CarritoService;
use Illuminate\Http\Request;

class AgendaController extends Controller
{
    public function __construct(
        private AgendaService $agenda,
        private CarritoService $carritos,
    ) {
    }

    public function cupos(Request $request)
    {
        $datos = $request->validate([
            'mes' => ['required', 'date_format:Y-m'],
            'tienda_id' => ['nullable', 'exists:tiendas,id'],
        ]);

        $tiendaId = $this->carritos->obtener($request->user()->cliente)?->tienda_id
            ?? ($datos['tienda_id'] ?? null);

        if (! $tiendaId) {
            return response()->json([
                'message' => 'No hay una tienda para consultar.',
                'errors' => ['tienda_id' => ['Agrega productos al carrito primero.']],
            ], 422);
        }

        $tienda = Tienda::findOrFail($tiendaId);

        return response()->json([
            'datos' => $this->agenda->cuposDelMes($tienda, $datos['mes']),
        ]);
    }
}
