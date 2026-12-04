<?php

namespace App\Http\Controllers;

use App\Exceptions\FacturacionException;
use App\Http\Requests\AnularFacturaRequest;
use App\Http\Requests\FiltroFacturaRequest;
use App\Models\Factura;
use App\Models\Tienda;
use App\Services\FacturacionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class FacturaController extends Controller
{
    public function vista(): View
    {
        return view('facturas.index', [
            'tiendas' => Tienda::orderBy('nombre')->get(['id', 'nombre']),
        ]);
    }

    public function index(FiltroFacturaRequest $request): JsonResponse
    {
        $filtros = $request->validated();
        $buscar = trim($filtros['buscar'] ?? '');

        $consulta = Factura::query()
            ->when($buscar !== '', function ($q) use ($buscar) {
                $patron = '%' . addcslashes($buscar, '%_\\') . '%';

                $q->where(function ($c) use ($patron) {
                    $c->where('numero_factura', 'like', $patron)
                        ->orWhere('cliente_nombre', 'like', $patron)
                        ->orWhere('cliente_rtn', 'like', $patron);
                });
            })
            ->when($filtros['desde'] ?? null, fn ($q, $desde) => $q->whereDate('fecha_emision', '>=', $desde))
            ->when($filtros['hasta'] ?? null, fn ($q, $hasta) => $q->whereDate('fecha_emision', '<=', $hasta))
            ->when($filtros['tienda_id'] ?? null, fn ($q, $tiendaId) => $q->whereHas('autorizacionCai.puntoEmision', fn ($punto) => $punto->where('tienda_id', $tiendaId)))
            ->when($filtros['estado'] ?? null, fn ($q, $estado) => $q->where('estado', $estado));

        $totalFacturado = (clone $consulta)->where('estado', 'emitida')->sum('total');

        $facturas = $consulta
            ->with('autorizacionCai.puntoEmision.tienda:id,nombre')
            ->orderByDesc('fecha_emision')
            ->orderByDesc('id')
            ->paginate(10);

        return response()->json([
            'facturas' => $facturas->getCollection()->map(fn (Factura $factura) => [
                'id' => $factura->id,
                'numero_factura' => $factura->numero_factura,
                'fecha_emision' => $factura->fecha_emision->format('Y-m-d H:i:s'),
                'cliente_nombre' => $factura->cliente_nombre,
                'cliente_rtn' => $factura->cliente_rtn,
                'total' => (float) $factura->total,
                'estado' => $factura->estado,
                'tienda' => $factura->autorizacionCai->puntoEmision->tienda->nombre,
            ]),
            'pagina' => $facturas->currentPage(),
            'ultima_pagina' => $facturas->lastPage(),
            'total' => $facturas->total(),
            'total_facturado' => round((float) $totalFacturado, 2),
        ]);
    }

    public function anular(AnularFacturaRequest $request, Factura $factura, FacturacionService $servicio): JsonResponse
    {
        try {
            $servicio->anular($factura, $request->validated('motivo'), $request->user()->empleado->id);
        } catch (FacturacionException $e) {
            return response()->json(['mensaje' => $e->getMessage()], 422);
        }

        return response()->json(['mensaje' => "Factura {$factura->numero_factura} anulada."]);
    }

    public function show(Request $request, Factura $factura): View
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