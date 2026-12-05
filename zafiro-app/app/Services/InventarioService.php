<?php

namespace App\Services;

use App\Models\CompraInsumo;
use App\Models\Insumo;
use App\Models\InventarioTienda;
use App\Models\LoteInsumo;
use App\Models\Merma;
use App\Models\MovimientoInventario;
use App\Models\Pedido;
use App\Models\PedidoItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * I5 - Servicio de inventario.
 * Descuenta las recetas de los lotes del más antiguo al más nuevo (PEPS),
 * deja cada salida en el kardex (movimientos_inventario) y mantiene stock_actual = suma de los lotes.
 * Lo usa el checkout del I4; también se puede llamar al pasar un arreglo a "En armado".
 * Un arreglo ya descontado no se vuelve a descontar.
 */
class InventarioService
{
    // Verifica que alcance el stock para todo el pedido y lo descuenta.
    // Si falta algo, lanza 422 sin descontar nada (todo va en la misma transacción).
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

        $this->recalcularStock($tiendaId, $insumoId);
    }

    // Registra una pérdida (marchita, dañada, vencida...) y la descuenta de su lote.
    // La pantalla de mermas es del I3; este método es el que descuenta el inventario.
    public function registrarMerma(LoteInsumo $lote, float $cantidad, string $motivo, int $empleadoId, ?string $observacion = null): Merma
    {
        return DB::transaction(function () use ($lote, $cantidad, $motivo, $empleadoId, $observacion) {
            $lote = LoteInsumo::whereKey($lote->id)->lockForUpdate()->firstOrFail();

            if ($cantidad <= 0 || $cantidad > (float) $lote->cantidad_disponible + 0.001) {
                throw ValidationException::withMessages([
                    'cantidad' => "La cantidad debe estar entre 0 y lo disponible del lote ({$lote->cantidad_disponible}).",
                ]);
            }

            $merma = Merma::create([
                'lote_insumo_id' => $lote->id,
                'empleado_id' => $empleadoId,
                'cantidad' => $cantidad,
                'motivo' => $motivo,
                'observacion' => $observacion,
                'fecha' => now(),
            ]);

            $lote->update(['cantidad_disponible' => round($lote->cantidad_disponible - $cantidad, 2)]);

            MovimientoInventario::create([
                'lote_insumo_id' => $lote->id,
                'empleado_id' => $empleadoId,
                'tipo' => 'merma',
                'cantidad' => $cantidad,
                'merma_id' => $merma->id,
                'motivo' => 'Merma: ' . $motivo,
            ]);

            $this->recalcularStock($lote->tienda_id, $lote->insumo_id);

            return $merma;
        });
    }

    // Recibe una compra en borrador: cada línea crea un lote con su propio costo (para el PEPS)
    public function recibirCompra(CompraInsumo $compra, int $empleadoId): void
    {
        DB::transaction(function () use ($compra, $empleadoId) {
            $compra = CompraInsumo::whereKey($compra->id)->lockForUpdate()->firstOrFail();

            if ($compra->estado !== 'borrador') {
                throw ValidationException::withMessages(['estado' => 'Solo se puede recibir una compra en borrador.']);
            }

            $codigoTienda = DB::table('tiendas')->where('id', $compra->tienda_id)->value('codigo');

            foreach ($compra->detalles()->with('insumo')->get() as $detalle) {
                // Si el insumo no existía en esta tienda, se agrega a su inventario
                InventarioTienda::firstOrCreate(
                    ['tienda_id' => $compra->tienda_id, 'insumo_id' => $detalle->insumo_id],
                    ['stock_actual' => 0, 'stock_minimo' => 0]
                );

                $lote = LoteInsumo::create([
                    'tienda_id' => $compra->tienda_id,
                    'insumo_id' => $detalle->insumo_id,
                    'detalle_compra_id' => $detalle->id,
                    'codigo_lote' => "L-{$codigoTienda}-{$detalle->insumo->sku}-D{$detalle->id}",   // D = detalle de compra, nunca se repite,
                    'cantidad_inicial' => $detalle->cantidad,
                    'cantidad_disponible' => $detalle->cantidad,
                    'costo_unitario' => $detalle->costo_unitario,
                    'fecha_ingreso' => now(),
                    'fecha_vencimiento' => $this->vencimiento($detalle->insumo),
                ]);

                MovimientoInventario::create([
                    'lote_insumo_id' => $lote->id,
                    'empleado_id' => $empleadoId,
                    'tipo' => 'entrada_compra',
                    'cantidad' => $detalle->cantidad,
                    'motivo' => 'Ingreso por compra ' . ($compra->numero_documento ?? "#{$compra->id}"),
                ]);

                $this->recalcularStock($compra->tienda_id, $detalle->insumo_id);
            }

            $compra->update(['estado' => 'recibida']);
        });
    }

    // stock_actual siempre es la suma de los lotes de ese insumo en esa tienda
    private function recalcularStock(int $tiendaId, int $insumoId): void
    {
        InventarioTienda::where('tienda_id', $tiendaId)->where('insumo_id', $insumoId)->update([
            'stock_actual' => LoteInsumo::where('tienda_id', $tiendaId)->where('insumo_id', $insumoId)->sum('cantidad_disponible'),
        ]);
    }

    // Flores y follajes vencen según su vida en florero (7 días si no tiene dato); lo demás no vence
    private function vencimiento(Insumo $insumo): ?string
    {
        $dias = DB::table('detalles_flor')->where('insumo_id', $insumo->id)->value('vida_florero_dias');
        $esFlor = DB::table('categorias_insumo')->where('id', $insumo->categoria_insumo_id)->whereIn('slug', ['flores', 'follajes'])->exists();

        return $esFlor ? today()->addDays($dias ?: 7)->toDateString() : null;
    }

    // Un arreglo ya descontado tiene movimientos de consumo en el kardex
    private function yaDescontado(PedidoItem $item): bool
    {
        return MovimientoInventario::where('pedido_item_id', $item->id)->where('tipo', 'consumo_armado')->exists();
    }
}
