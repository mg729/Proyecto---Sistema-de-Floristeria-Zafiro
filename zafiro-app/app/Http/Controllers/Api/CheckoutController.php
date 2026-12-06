<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CheckoutRequest;
use App\Http\Requests\PagarPedidoRequest;
use App\Models\Pedido;
use App\Services\CheckoutService;

class CheckoutController extends Controller
{
    public function __construct(private CheckoutService $checkout)
    {
    }

    public function store(CheckoutRequest $request)
    {
        $pedido = $this->checkout->procesar(
            $request->user()->cliente,
            $request->user(),
            $request->validated()
        );

        return response()->json([
            'mensaje' => 'Pedido agendado.',
            'datos' => [
                'id' => $pedido->id,
                'codigo' => $pedido->codigo,
                'url' => route('pedido.confirmacion', $pedido),
            ],
        ], 201);
    }

    public function pagar(PagarPedidoRequest $request, Pedido $pedido)
    {
        $pedido = $this->checkout->pagar(
            $pedido,
            $request->user()->cliente,
            $request->user(),
            $request->validated(),
            $request->file('comprobante')
        );

        return response()->json([
            'mensaje' => 'Pago confirmado y factura emitida.',
            'datos' => [
                'id' => $pedido->id,
                'codigo' => $pedido->codigo,
                'factura_url' => $pedido->factura ? route('facturas.mostrar', $pedido->factura) : null,
            ],
        ]);
    }
}
