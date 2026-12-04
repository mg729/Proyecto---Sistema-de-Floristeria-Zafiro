<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CarritoItemRequest;
use App\Models\CarritoItem;
use App\Services\CarritoService;
use Illuminate\Http\Request;

class CarritoController extends Controller
{
    public function __construct(private CarritoService $carritos)
    {
    }

    public function index(Request $request)
    {
        $carrito = $this->carritos->obtener($request->user()->cliente);

        $datos = $this->carritos->resumen(
            $carrito,
            $request->query('tipo', 'domicilio'),
            $request->integer('zona_id') ?: null
        );

        return response()->json(['datos' => $datos]);
    }

    public function store(CarritoItemRequest $request)
    {
        $carrito = $this->carritos->agregar($request->user()->cliente, $request->validated());

        return response()->json([
            'mensaje' => 'Producto agregado al carrito.',
            'datos' => $this->carritos->resumen($carrito),
        ], 201);
    }

    public function update(Request $request, CarritoItem $item)
    {
        $this->revisarDueno($request, $item);

        $datos = $request->validate([
            'cantidad' => ['sometimes', 'integer', 'min:1', 'max:99'],
            'plantilla_tarjeta_id' => ['nullable', 'exists:plantillas_tarjeta,id'],
            'dedicatoria_para' => ['nullable', 'string', 'max:100'],
            'dedicatoria_mensaje' => ['nullable', 'string', 'max:500'],
            'dedicatoria_firma' => ['nullable', 'string', 'max:100'],
        ]);

        $carrito = $this->carritos->actualizarItem($item, $datos);

        return response()->json([
            'mensaje' => 'Carrito actualizado.',
            'datos' => $this->carritos->resumen($carrito),
        ]);
    }

    public function destroy(Request $request, CarritoItem $item)
    {
        $this->revisarDueno($request, $item);

        $carrito = $this->carritos->quitar($item);

        return response()->json([
            'mensaje' => 'Producto eliminado del carrito.',
            'datos' => $this->carritos->resumen($carrito),
        ]);
    }

    public function aplicarCupon(Request $request)
    {
        $datos = $request->validate(['codigo' => ['required', 'string', 'max:30']]);

        $cliente = $request->user()->cliente;
        $carrito = $this->carritos->obtener($cliente);

        if (! $carrito || $carrito->items->isEmpty()) {
            return response()->json(['message' => 'Tu carrito está vacío.', 'errors' => ['codigo' => ['Tu carrito está vacío.']]], 422);
        }

        $this->carritos->aplicarCupon($carrito, $cliente, $datos['codigo']);

        return response()->json([
            'mensaje' => 'Cupón aplicado.',
            'datos' => $this->carritos->resumen($carrito->fresh('items')),
        ]);
    }

    public function quitarCupon(Request $request)
    {
        $carrito = $this->carritos->obtener($request->user()->cliente);

        if ($carrito) {
            $this->carritos->quitarCupon($carrito);
        }

        return response()->json([
            'mensaje' => 'Cupón quitado.',
            'datos' => $this->carritos->resumen($carrito?->fresh('items')),
        ]);
    }

    private function revisarDueno(Request $request, CarritoItem $item): void
    {
        abort_unless((int) $item->carrito->cliente_id === (int) $request->user()->cliente->id, 403, 'No autorizado.');
    }
}
