<?php

namespace App\Http\Controllers;

use App\Models\Entrega;
use App\Models\Factura;
use App\Models\Pedido;
use App\Models\Tienda;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PanelController extends Controller
{
    public function index(Request $request): View
    {
        $tiendas = Tienda::query()
            ->where('activo', true)
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'codigo']);

        $tiendaSeleccionada = $request->integer('tienda') > 0
            ? $tiendas->firstWhere('id', $request->integer('tienda'))
            : null;

        if ($request->integer('tienda') > 0 && ! $tiendaSeleccionada) {
            abort(404);
        }

        $tiendaId = $tiendaSeleccionada?->id;

        $facturasEmitidas = Factura::query()
            ->where('estado', 'emitida')
            ->when($tiendaId, fn ($query) => $query->whereHas(
                'pedido',
                fn ($pedido) => $pedido->where('tienda_id', $tiendaId)
            ));
        $ventasTotales = (float) (clone $facturasEmitidas)->sum('total');
        $cantidadFacturas = (clone $facturasEmitidas)->count();

        $pedidosMes = Pedido::query()
            ->when($tiendaId, fn ($query) => $query->where('tienda_id', $tiendaId))
            ->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->count();

        $entregasCompletadas = Entrega::query()
            ->with('turno')
            ->whereNotNull('fecha_hora_entrega')
            ->when($tiendaId, fn ($query) => $query->whereHas(
                'pedido',
                fn ($pedido) => $pedido->where('tienda_id', $tiendaId)
            ))
            ->get();

        $totalEntregasCompletadas = $entregasCompletadas->count();
        $entregasPuntuales = $entregasCompletadas
            ->filter(fn (Entrega $entrega) => $this->esEntregaPuntual($entrega))
            ->count();
        $efectividadEntrega = $totalEntregasCompletadas > 0
            ? (int) round($entregasPuntuales / $totalEntregasCompletadas * 100)
            : null;

        $consultaStockBajo = DB::table('inventario_tienda as it')
            ->join('insumos as i', 'i.id', '=', 'it.insumo_id')
            ->whereNull('i.deleted_at')
            ->where('i.activo', true)
            ->whereColumn('it.stock_actual', '<=', 'it.stock_minimo')
            ->when($tiendaId, fn ($query) => $query->where('it.tienda_id', $tiendaId));

        $insumosStockBajo = (clone $consultaStockBajo)
            ->distinct()
            ->count('it.insumo_id');
        $alertasStockBajo = (clone $consultaStockBajo)->count();

        $stockBajo = (clone $consultaStockBajo)
            ->join('tiendas as t', 't.id', '=', 'it.tienda_id')
            ->orderByRaw('(it.stock_minimo - it.stock_actual) DESC')
            ->orderBy('i.nombre')
            ->limit(5)
            ->get([
                'i.nombre',
                't.nombre as tienda',
                'it.stock_actual',
                'it.stock_minimo',
            ]);

        $ocasionesTop = DB::table('pedido_items as pi')
            ->join('variantes_arreglo as v', 'v.id', '=', 'pi.variante_arreglo_id')
            ->join('arreglos as a', 'a.id', '=', 'v.arreglo_id')
            ->join('arreglo_ocasion as ao', 'ao.arreglo_id', '=', 'a.id')
            ->join('ocasiones as o', 'o.id', '=', 'ao.ocasion_id')
            ->join('pedidos as p', 'p.id', '=', 'pi.pedido_id')
            ->join('estados_pedido as ep', 'ep.id', '=', 'p.estado_pedido_id')
            ->where('ep.slug', '!=', 'cancelado')
            ->whereNull('a.deleted_at')
            ->when($tiendaId, fn ($query) => $query->where('p.tienda_id', $tiendaId))
            ->selectRaw('o.nombre, COUNT(DISTINCT p.id) as pedidos')
            ->groupBy('o.id', 'o.nombre')
            ->orderByDesc('pedidos')
            ->limit(5)
            ->get();

        $floresPopulares = DB::table('movimientos_inventario as mi')
            ->join('lotes_insumo as li', 'li.id', '=', 'mi.lote_insumo_id')
            ->join('insumos as i', 'i.id', '=', 'li.insumo_id')
            ->join('categorias_insumo as c', 'c.id', '=', 'i.categoria_insumo_id')
            ->where('mi.tipo', 'consumo_armado')
            ->where('c.slug', 'flores')
            ->whereNull('i.deleted_at')
            ->when($tiendaId, fn ($query) => $query->where('li.tienda_id', $tiendaId))
            ->selectRaw('i.nombre, SUM(mi.cantidad) as unidades')
            ->groupBy('i.id', 'i.nombre')
            ->orderByDesc('unidades')
            ->limit(5)
            ->get();

        $pedidosRecientes = Pedido::query()
            ->with(['cliente.user', 'estado', 'entrega.turno'])
            ->when($tiendaId, fn ($query) => $query->where('tienda_id', $tiendaId))
            ->latest('created_at')
            ->limit(5)
            ->get();

        return view('panel.dashboard', compact(
            'tiendas',
            'tiendaSeleccionada',
            'ventasTotales',
            'cantidadFacturas',
            'pedidosMes',
            'entregasPuntuales',
            'totalEntregasCompletadas',
            'efectividadEntrega',
            'insumosStockBajo',
            'alertasStockBajo',
            'stockBajo',
            'ocasionesTop',
            'floresPopulares',
            'pedidosRecientes',
        ));
    }

    private function esEntregaPuntual(Entrega $entrega): bool
    {
        if (! $entrega->fecha_hora_entrega || ! $entrega->turno) {
            return false;
        }

        return $entrega->fecha_hora_entrega->toDateString() === $entrega->fecha_entrega?->toDateString()
            && $entrega->fecha_hora_entrega->format('H:i:s') >= $entrega->turno->hora_inicio
            && $entrega->fecha_hora_entrega->format('H:i:s') <= $entrega->turno->hora_fin;
    }
}
