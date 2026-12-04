<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CarritoItemRequest;
use App\Models\Carrito;
use App\Models\CarritoItem;
use App\Models\Tienda;
use Illuminate\Http\Request;

class CarritoController extends Controller
{
    public function index(Request $request)
    {
        $cliente = $request->user()->cliente;

        $carrito = Carrito::with('items')
            ->where('cliente_id', $cliente->id)
            ->where('expira_en', '>', now())
            ->first();

        return response()->json(['datos' => $carrito]);
    }

    public function store(CarritoItemRequest $request)
    {
        $cliente = $request->user()->cliente;
        $datos = $request->validated();
        $tiendaId = $datos['tienda_id'] ?? Tienda::firstOrFail()->id;

        $carrito = Carrito::firstOrCreate(
            ['cliente_id' => $cliente->id, 'tienda_id' => $tiendaId],
            ['expira_en' => now()->addHours(4)]
        );

        $carrito->update(['expira_en' => now()->addHours(4)]);

        $filtro = [
            'carrito_id' => $carrito->id,
            'variante_arreglo_id' => $datos['variante_arreglo_id'] ?? null,
            'diseno_personalizado_id' => $datos['diseno_personalizado_id'] ?? null,
        ];

        $item = CarritoItem::where($filtro)->first();

        if ($item) {
            $item->increment('cantidad', $datos['cantidad']);
        } else {
            $item = CarritoItem::create($filtro + ['cantidad' => $datos['cantidad']]);
        }

        return response()->json([
            'mensaje' => 'Producto agregado al carrito.',
            'datos' => $carrito->load('items'),
        ], 201);
    }

    public function update(Request $request, CarritoItem $item)
    {
        if ($item->carrito->cliente_id !== $request->user()->cliente->id) {
            return response()->json(['mensaje' => 'No autorizado.'], 403);
        }

        $datos = $request->validate([
            'cantidad' => ['required', 'integer', 'min:1'],
        ]);

        $item->update($datos);
        $item->carrito->update(['expira_en' => now()->addHours(4)]);

        return response()->json([
            'mensaje' => 'Cantidad actualizada.',
            'datos' => $item->carrito->load('items'),
        ]);
    }

    public function destroy(Request $request, CarritoItem $item)
    {
        if ($item->carrito->cliente_id !== $request->user()->cliente->id) {
            return response()->json(['mensaje' => 'No autorizado.'], 403);
        }

        $carrito = $item->carrito;
        $item->delete();

        return response()->json([
            'mensaje' => 'Producto eliminado del carrito.',
            'datos' => $carrito->load('items'),
        ]);
    }
}
