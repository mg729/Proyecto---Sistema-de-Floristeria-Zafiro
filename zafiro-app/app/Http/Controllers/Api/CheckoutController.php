<?php


namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CheckoutRequest;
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
            $request->validated(),
            $request->file('comprobante')
        );

        return response()->json([
            'mensaje' => 'Pedido creado.',
            'datos' => [
                'id' => $pedido->id,
                'codigo' => $pedido->codigo,
                'url' => route('pedido.confirmacion', $pedido),
            ],
        ], 201);
    }
}
