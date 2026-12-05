<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\InventarioTiendaRequest;
use App\Models\InventarioTienda;
use App\Models\LoteInsumo;
use App\Models\Tienda;
use App\Services\InventarioService;
use Illuminate\Http\Request;

class InventarioController extends Controller
{
    // web.php: la pantalla con la lista de tiendas
    public function pantalla(Request $request)
    {
        $tiendaId = $this->tiendaId($request);

        return view('taller.inventario.index', [
                'tiendas' => Tienda::orderBy('nombre')->get(),
                'tiendaId' => $tiendaId,
        ]);
    }

    // api.php: la existencia y los lotes por vencer de una tienda, en JSON
    public function index(Request $request)
    {
        $tiendaId = $this->tiendaId($request);

        $existencias = InventarioTienda::with(['insumo.unidadMedida', 'insumo.categoria'])
            ->where('tienda_id', $tiendaId)
            ->get()
            ->sortBy(fn ($fila) => $fila->insumo?->nombre)
            ->values();

        return response()->json([
            'datos' => [
                'existencias' => $existencias,
                'por_vencer' => $this->lotesPorVencer($tiendaId),
                'vencidos' => $this->lotesVencidos($tiendaId),
            ],
        ]);
    }

    // api.php · POST /api/admin/inventario/lotes/{lote}/merma: el lote vencido pasa completo a merma
    public function mermaVencido(Request $request, LoteInsumo $lote, InventarioService $inventario)
    {
        $empleadoId = $request->user()->empleado?->id;
        if (! $empleadoId) {
            return response()->json(['mensaje' => 'Su usuario no está registrado como empleado.'], 403);
        }

        if (! $lote->fecha_vencimiento || $lote->fecha_vencimiento >= today() || $lote->cantidad_disponible <= 0) {
            return response()->json(['mensaje' => 'Ese lote no está vencido o ya no tiene existencia.'], 409);
        }

        $inventario->registrarMerma($lote, (float) $lote->cantidad_disponible, 'vencida', $empleadoId, 'Lote vencido dado de baja desde inventario.');

        return response()->json(['mensaje' => "Lote {$lote->codigo_lote} pasado a merma."], 201);
    }

    // Solo se editan el mínimo y la ubicación; stock_actual lo mueven los lotes
    public function update(InventarioTiendaRequest $request, InventarioTienda $inventario)
    {
        $inventario->update($request->validated());

        return response()->json([
            'mensaje' => 'Inventario actualizado.',
            'datos' => $inventario->fresh(['insumo.unidadMedida', 'insumo.categoria']),
        ]);
    }

    // GET /api/inventario/alertas: insumos bajo el mínimo y lotes por vencer de la tienda
    public function alertas(Request $request)
    {
        $tiendaId = $this->tiendaId($request);

        $bajoMinimo = InventarioTienda::with('insumo.unidadMedida')
            ->where('tienda_id', $tiendaId)
            ->whereColumn('stock_actual', '<', 'stock_minimo')
            ->get();

        return response()->json([
            'datos' => [
                'bajo_minimo' => $bajoMinimo,
                'por_vencer' => $this->lotesPorVencer($tiendaId),
            ],
        ]);
    }

    private function lotesPorVencer(?int $tiendaId)
    {
        return LoteInsumo::with('insumo')
            ->where('tienda_id', $tiendaId)
            ->where('cantidad_disponible', '>', 0)
            ->whereBetween('fecha_vencimiento', [today(), today()->addDays(3)])
            ->orderBy('fecha_vencimiento')
            ->get();
    }

    // Lotes con fecha de vencimiento pasada que todavía tienen existencia
    private function lotesVencidos(?int $tiendaId)
    {
        return LoteInsumo::with('insumo.unidadMedida')
            ->where('tienda_id', $tiendaId)
            ->where('cantidad_disponible', '>', 0)
            ->where('fecha_vencimiento', '<', today())
            ->orderBy('fecha_vencimiento')
            ->get();
    }

    // La tienda elegida en el <select>; si no, la del empleado; si no tiene, la primera
    private function tiendaId(Request $request): ?int
    {
        if ($request->filled('tienda_id')) {
            return $request->integer('tienda_id');
        }

        return $request->user()?->empleado?->tienda_id ?? Tienda::value('id');
    }
}
