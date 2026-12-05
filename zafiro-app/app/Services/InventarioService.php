<?php

namespace App\Services;

use App\Models\Insumo;
use App\Models\InventarioTienda;
use App\Models\LoteInsumo;
use App\Models\MovimientoInventario;
use App\Models\Pedido;
use App\Models\PedidoItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * I5 - Servicio de inventario.
 * Descuenta las recetas de los lotes del más antiguo al más nuevo (PEPS)
 */
class InventarioService
{
    // Verifica que alcance el stock para todo el pedido y lo descuenta.
    public function consumirPedido(Pedido $pedido, ?int $empleadoId = null): void
    {
        DB::transaction(function () use ($pedido, $empleadoId) {
            $items = PedidoItem::where('pedido_id', $pedido->id)->get()
                ->reject(fn ($item) => $this->yaDescontado($item));

            $this->verificarStock($pedido->tienda_id, $items);

            foreach ($items as $item) {
                $this->consumirArreglo($item, $pedido->tienda_id, $empleadoId);
            }
        });
    }

    // Descuenta un solo arreglo (para el Kanban, al pasar a "En armado")
    public function consumirArreglo(PedidoItem $item, int $tiendaId, ?int $empleadoId = null): void
    {
        if ($this->yaDescontado($item)) {
            return;
        }

        DB::transaction(function () use ($item, $tiendaId, $empleadoId) {
            foreach ($this->necesidades($item) as $insumoId => $cantidad) {
                $this->consumirPeps($tiendaId, $insumoId, $cantidad, $item->id, $empleadoId);
            }
        });
    }

    // Insumos que lleva un arreglo × su cantidad: [insumo_id => cantidad]
    public function necesidades(PedidoItem $item): array
    {
        if ($item->variante_arreglo_id) {
            $receta = DB::table('receta_items')
                ->where('variante_arreglo_id', $item->variante_arreglo_id)
                ->pluck('cantidad', 'insumo_id')
                ->all();
        } else {
            // Diseño personalizado: sus componentes más una base
            $receta = DB::table('diseno_componentes')
                ->where('diseno_personalizado_id', $item->diseno_personalizado_id)
                ->pluck('cantidad', 'insumo_id')
                ->all();

            $base = DB::table('disenos_personalizados')->where('id', $item->diseno_personalizado_id)->value('base_insumo_id');
            if ($base) {
                $receta[$base] = ($receta[$base] ?? 0) + 1;
            }
        }

        return array_map(fn ($cantidad) => round((float) $cantidad * $item->cantidad, 2), $receta);
    }

    // Suma lo que necesitan todos los arreglos y lo compara con stock_actual de la tienda
    private function verificarStock(int $tiendaId, $items): void
    {
        $total = [];
        foreach ($items as $item) {
            foreach ($this->necesidades($item) as $insumoId => $cantidad) {
                $total[$insumoId] = ($total[$insumoId] ?? 0) + $cantidad;
            }
        }

        if (! $total) {
            return;
        }

        // lockForUpdate: dos compras al mismo tiempo no pueden tomar el mismo stock
        $stock = InventarioTienda::where('tienda_id', $tiendaId)
            ->whereIn('insumo_id', array_keys($total))
            ->lockForUpdate()
            ->pluck('stock_actual', 'insumo_id');

        $faltantes = [];
        foreach ($total as $insumoId => $cantidad) {
            $hay = (float) ($stock[$insumoId] ?? 0);
            if ($hay + 0.001 < $cantidad) {
                $insumo = Insumo::with('unidadMedida')->find($insumoId);
                $faltantes[] = sprintf('%s (faltan %s %s)', $insumo?->nombre ?? "insumo {$insumoId}",
                    round($cantidad - $hay, 2), $insumo?->unidadMedida?->abreviatura ?? '');
            }
        }

        if ($faltantes) {
            throw ValidationException::withMessages([
                'carrito' => 'No hay suficiente inventario en la tienda para: ' . implode(', ', $faltantes) . '.',
            ]);
        }
    }

    // Toma la cantidad de los lotes con existencia, del más antiguo al más nuevo
    private function consumirPeps(int $tiendaId, int $insumoId, float $cantidad, int $itemId, ?int $empleadoId): void
    {
        $lotes = LoteInsumo::where('tienda_id', $tiendaId)
            ->where('insumo_id', $insumoId)
            ->where('cantidad_disponible', '>', 0)
            ->orderBy('fecha_ingreso')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        $pendiente = $cantidad;

        foreach ($lotes as $lote) {
            if ($pendiente <= 0.001) {
                break;
            }

            $tomado = min((float) $lote->cantidad_disponible, $pendiente);
            $lote->update(['cantidad_disponible' => round($lote->cantidad_disponible - $tomado, 2)]);

            MovimientoInventario::create([
                'lote_insumo_id' => $lote->id,
                'empleado_id' => $empleadoId,
                'tipo' => 'consumo_armado',
                'cantidad' => $tomado,
                'pedido_item_id' => $itemId,
                'motivo' => 'Consumo por receta',
            ]);

            $pendiente = round($pendiente - $tomado, 2);
        }

        if ($pendiente > 0.001) {
            $nombre = Insumo::whereKey($insumoId)->value('nombre') ?? "insumo {$insumoId}";
            throw ValidationException::withMessages([
                'carrito' => "No hay suficiente {$nombre} en los lotes de la tienda.",
            ]);
        }

        // stock_actual siempre es la suma de los lotes de ese insumo en esa tienda
        InventarioTienda::where('tienda_id', $tiendaId)->where('insumo_id', $insumoId)->update([
            'stock_actual' => LoteInsumo::where('tienda_id', $tiendaId)->where('insumo_id', $insumoId)->sum('cantidad_disponible'),
        ]);
    }

    // Un arreglo ya descontado tiene movimientos de consumo en el kardex
    private function yaDescontado(PedidoItem $item): bool
    {
        return MovimientoInventario::where('pedido_item_id', $item->id)->where('tipo', 'consumo_armado')->exists();
    }
}