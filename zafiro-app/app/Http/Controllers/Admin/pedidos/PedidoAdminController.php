<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pedido;
use App\Services\CheckoutService;
use Illuminate\Http\Request;

// I4 - Pedidos por cobrar y cancelación (solo administrador)
class PedidoAdminController extends Controller
{
    private const VISIBLES = ['pendiente', 'en_armado', 'listo_para_entregar', 'cancelado'];
    private const CANCELABLES = ['pendiente', 'en_armado', 'listo_para_entregar'];

    public function pantalla()
    {
        return view('admin.pedidos.index');
    }

    public function index()
    {
        $pedidos = Pedido::with([
            'estado:id,nombre,slug',
            'cliente.user:id,nombre,apellido',
            'tienda:id,nombre,codigo',
            'entrega:id,pedido_id,tipo,fecha_entrega',
            'pagos.metodoPago:id,nombre,slug',
        ])
            ->whereHas('estado', fn ($q) => $q->whereIn('slug', self::VISIBLES))
            ->latest('id')
            ->take(200)
            ->get()
            ->map(function (Pedido $p) {
                $efectivo = $p->pagos->first(fn ($pago) => $pago->estado === 'pendiente' && $pago->metodoPago?->slug === 'efectivo');

                return [
                    'id' => $p->id,
                    'codigo' => $p->codigo,
                    'cliente' => trim(($p->cliente?->user?->nombre ?? '') . ' ' . ($p->cliente?->user?->apellido ?? '')) ?: '—',
                    'tienda' => $p->tienda?->nombre,
                    'estado' => $p->estado->slug,
                    'estado_nombre' => $p->estado->nombre,
                    'total' => (float) $p->total,
                    'tipo_entrega' => $p->entrega?->tipo,
                    'fecha_entrega' => $p->entrega?->fecha_entrega?->format('d/m/Y'),
                    'fecha_limite_pago' => $p->fecha_limite_pago?->format('d/m/Y H:i'),
                    'vencido' => $p->estado->slug === 'listo_para_entregar' && ! $efectivo && $p->fecha_limite_pago?->isPast(),
                    'paga_efectivo' => (bool) $efectivo,
                    'motivo_cancelacion' => $p->motivo_cancelacion,
                    'cancelable' => in_array($p->estado->slug, self::CANCELABLES, true),
                ];
            });

        return response()->json(['datos' => $pedidos]);
    }

    public function cancelar(Request $request, Pedido $pedido, CheckoutService $checkout)
    {
        $datos = $request->validate(
            ['motivo' => ['required', 'string', 'min:5', 'max:255']],
            ['motivo.required' => 'Escribe el motivo de la cancelación.', 'motivo.min' => 'El motivo es muy corto.']
        );

        $pedido = $checkout->cancelar($pedido, $request->user(), $datos['motivo']);

        return response()->json([
            'mensaje' => "Pedido {$pedido->codigo} cancelado.",
            'datos' => ['id' => $pedido->id, 'estado' => $pedido->estado->slug],
        ]);
    }
}
