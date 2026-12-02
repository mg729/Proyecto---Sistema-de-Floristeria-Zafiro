<?php

namespace App\Http\Controllers;

use App\Models\Factura;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class FacturaController extends Controller
{
    public function mostrar(Request $request, Factura $factura): View
    {
        $usuario = $request->user();
        $pedido = DB::table('pedidos')->where('id', $factura->pedido_id)->first(['codigo', 'cliente_id']);

        $esAdmin = $usuario->rolSlug() === 'admin';
        $esDueno = $usuario->cliente && (int) $usuario->cliente->id === (int) $pedido->cliente_id;

        abort_unless($esAdmin || $esDueno, 404);

        $factura->load(['detalles', 'autorizacionCai.puntoEmision.tienda.empresa']);

        $metodoPago = DB::table('pagos')
            ->join('metodos_pago', 'metodos_pago.id', '=', 'pagos.metodo_pago_id')
            ->where('pagos.pedido_id', $factura->pedido_id)
            ->where('pagos.estado', 'aprobado')
            ->value('metodos_pago.nombre');

        return view('facturas.mostrar', [
            'factura' => $factura,
            'cai' => $factura->autorizacionCai,
            'tienda' => $factura->autorizacionCai->puntoEmision->tienda,
            'empresa' => $factura->autorizacionCai->puntoEmision->tienda->empresa,
            'codigoPedido' => $pedido->codigo,
            'metodoPago' => $metodoPago,
            'tirilla' => $request->query('formato') === 'tirilla',
        ]);
    }
}