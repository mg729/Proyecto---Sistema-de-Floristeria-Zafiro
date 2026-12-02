<?php

namespace App\Http\Controllers;

use App\Exceptions\FacturacionException;
use App\Models\Factura;
use App\Models\Tienda;
use App\Services\FacturacionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class FacturaController extends Controller
{
    public function index(): View
    {
        return view('facturas.index', [
            'tiendas' => Tienda::orderBy('nombre')->get(['id', 'nombre']),
        ]);
    }

    public function listar(Request $request): JsonResponse
    {
        $buscar = trim((string) $request->query('buscar'));

        $consulta = DB::table('facturas')
            ->join('autorizaciones_cai', 'autorizaciones_cai.id', '=', 'facturas.autorizacion_cai_id')
            ->join('puntos_emision', 'puntos_emision.id', '=', 'autorizaciones_cai.punto_emision_id')
            ->join('tiendas', 'tiendas.id', '=', 'puntos_emision.tienda_id')
            ->when($buscar !== '', function ($q) use ($buscar) {
                $q->where(function ($c) use ($buscar) {
                    $c->where('facturas.numero_factura', 'like', "%{$buscar}%")
                        ->orWhere('facturas.cliente_nombre', 'like', "%{$buscar}%")
                        ->orWhere('facturas.cliente_rtn', 'like', "%{$buscar}%");
                });
            })
            ->when($request->filled('desde'), fn ($q) => $q->whereDate('facturas.fecha_emision', '>=', $request->query('desde')))
            ->when($request->filled('hasta'), fn ($q) => $q->whereDate('facturas.fecha_emision', '<=', $request->query('hasta')))
            ->when($request->filled('tienda_id'), fn ($q) => $q->where('tiendas.id', $request->query('tienda_id')))
            ->when($request->filled('estado'), fn ($q) => $q->where('facturas.estado', $request->query('estado')));

        $totalFacturado = (clone $consulta)->where('facturas.estado', 'emitida')->sum('facturas.total');

        $facturas = $consulta
            ->orderByDesc('facturas.fecha_emision')
            ->orderByDesc('facturas.id')
            ->paginate(10, [
                'facturas.id',
                'facturas.numero_factura',
                'facturas.fecha_emision',
                'facturas.cliente_nombre',
                'facturas.cliente_rtn',
                'facturas.total',
                'facturas.estado',
                'tiendas.nombre as tienda',
            ]);

        return response()->json([
            'facturas' => $facturas->items(),
            'pagina' => $facturas->currentPage(),
            'ultima_pagina' => $facturas->lastPage(),
            'total' => $facturas->total(),
            'total_facturado' => round((float) $totalFacturado, 2),
        ]);
    }

    public function anular(Request $request, Factura $factura, FacturacionService $servicio): JsonResponse
    {
        $request->validate(
            ['motivo' => ['required', 'string', 'min:10', 'max:255']],
            [
                'motivo.required' => 'Escribe el motivo de la anulación.',
                'motivo.min' => 'Explica el motivo con al menos 10 caracteres.',
                'motivo.max' => 'El motivo no puede pasar de 255 caracteres.',
            ]
        );

        try {
            $servicio->anular($factura, $request->motivo, $request->user()->empleado->id);
        } catch (FacturacionException $e) {
            return response()->json(['mensaje' => $e->getMessage()], 422);
        }

        return response()->json(['mensaje' => "Factura {$factura->numero_factura} anulada."]);
    }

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