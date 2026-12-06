<?php

namespace App\Http\Controllers\Cliente;

use App\Http\Controllers\Controller;
use App\Models\MetodoPago;
use App\Models\Pedido;
use App\Models\PlantillaTarjeta;
use App\Models\TarifaEnvio;
use App\Services\CarritoService;
use Illuminate\Http\Request;

class CompraController extends Controller
{
    public function __construct(private CarritoService $carritos)
    {
    }

    public function carrito()
    {
        $plantillas = PlantillaTarjeta::where('activo', true)->orderBy('nombre')->get(['id', 'nombre']);

        return view('cliente.carrito', compact('plantillas'));
    }

    public function checkout(Request $request)
    {
        $cliente = $request->user()->cliente;
        $carrito = $this->carritos->obtener($cliente);

        if (! $carrito || $carrito->items->isEmpty()) {
            return redirect()->route('carrito')->with('aviso', 'Tu carrito está vacío.');
        }

        $tarifas = TarifaEnvio::with('zona')
            ->where('tienda_id', $carrito->tienda_id)
            ->where('activo', true)
            ->whereHas('zona', fn ($q) => $q->where('activo', true))
            ->get()
            ->sortBy('zona.nombre');

        return view('cliente.checkout', [
            'cliente' => $cliente,
            'usuario' => $request->user(),
            'tienda' => $carrito->tienda,
            'tarifas' => $tarifas,
            'direcciones' => $cliente->direcciones()->with('zona')->orderByDesc('es_principal')->get(),
        ]);
    }

    public function confirmacion(Request $request, Pedido $pedido)
    {
        abort_unless((int) $pedido->cliente_id === (int) $request->user()->cliente->id, 403, 'Ese pedido no es tuyo.');

        $pedido->load(['items', 'entrega.turno', 'entrega.zona', 'pagos.metodoPago', 'estado', 'tienda', 'cupon', 'factura']);
        $metodos = MetodoPago::where('activo', true)->orderBy('id')->get();

        return view('cliente.confirmacion', compact('pedido', 'metodos'));
    }
}
