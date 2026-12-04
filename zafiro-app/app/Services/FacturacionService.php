<?php

namespace App\Services;

use App\Exceptions\FacturacionException;
use App\Models\AutorizacionCai;
use App\Models\Factura;
use App\Models\Pedido;
use App\Support\MontoEnLetras;
use Illuminate\Support\Facades\DB;

class FacturacionService
{
    public function emitir(int $pedidoId): Factura
    {
        return DB::transaction(function () use ($pedidoId) {
            $pedido = Pedido::with(['estado', 'cliente.user', 'items'])->lockForUpdate()->find($pedidoId);

            if (! $pedido) {
                throw new FacturacionException('El pedido no existe.');
            }

            if ($pedido->estado->slug !== 'pagado') {
                throw new FacturacionException('Solo se puede facturar un pedido en estado Pagado.');
            }

            if ($pedido->factura()->exists()) {
                throw new FacturacionException('Este pedido ya tiene factura.');
            }

            if (! $pedido->pagos()->where('estado', 'aprobado')->exists()) {
                throw new FacturacionException('El pedido no tiene un pago aprobado.');
            }

            $cai = $this->caiVigente($pedido->tienda_id);
            $correlativo = max($cai->ultimo_correlativo + 1, $cai->rango_inicial);

            if ($correlativo > $cai->rango_final) {
                throw new FacturacionException('El CAI de la tienda agotó su rango. Hay que registrar uno nuevo.');
            }

            $cliente = $pedido->cliente;

            $factura = Factura::create([
                'autorizacion_cai_id' => $cai->id,
                'pedido_id' => $pedido->id,
                'numero_factura' => sprintf('%s-%s-01-%08d', $cai->puntoEmision->tienda->codigo_establecimiento, $cai->puntoEmision->codigo, $correlativo),
                'correlativo' => $correlativo,
                'fecha_emision' => now(),
                'cliente_nombre' => $cliente->rtn && $cliente->nombre_facturacion
                    ? $cliente->nombre_facturacion
                    : "{$cliente->user->nombre} {$cliente->user->apellido}",
                'cliente_rtn' => $cliente->rtn,
                'importe_exento' => 0,
                'importe_gravado_15' => round($pedido->subtotal - $pedido->descuento_cupon + $pedido->costo_envio, 2),
                'descuento' => $pedido->descuento_cupon,
                'isv_15' => $pedido->isv,
                'total' => $pedido->total,
                'total_en_letras' => MontoEnLetras::convertir((float) $pedido->total),
                'estado' => 'emitida',
            ]);

            $this->crearDetalles($factura, $pedido);

            $cai->update(['ultimo_correlativo' => $correlativo]);

            return $factura;
        });
    }

    public function anular(Factura $factura, string $motivo, int $empleadoId): Factura
    {
        if ($factura->estado === 'anulada') {
            throw new FacturacionException('Esta factura ya está anulada.');
        }

        $factura->update([
            'estado' => 'anulada',
            'motivo_anulacion' => $motivo,
            'anulada_por' => $empleadoId,
            'fecha_anulacion' => now(),
        ]);

        return $factura;
    }

    private function caiVigente(int $tiendaId): AutorizacionCai
    {
        $cai = AutorizacionCai::with('puntoEmision.tienda')
            ->whereHas('puntoEmision', fn ($punto) => $punto->where('tienda_id', $tiendaId)->where('activo', true))
            ->whereHas('tipoDocumentoFiscal', fn ($tipo) => $tipo->where('codigo', '01'))
            ->where('activo', true)
            ->whereColumn('ultimo_correlativo', '<', 'rango_final')
            ->whereDate('fecha_autorizacion', '<=', today())
            ->whereDate('fecha_limite_emision', '>=', today())
            ->orderBy('fecha_limite_emision')
            ->lockForUpdate()
            ->first();

        if (! $cai) {
            throw new FacturacionException('La tienda no tiene un CAI vigente para facturar.');
        }

        return $cai;
    }

    private function crearDetalles(Factura $factura, Pedido $pedido): void
    {
        foreach ($pedido->items as $item) {
            $factura->detalles()->create([
                'descripcion' => $item->descripcion,
                'cantidad' => $item->cantidad,
                'precio_unitario' => $item->precio_unitario,
                'descuento' => $item->descuento,
                'total_linea' => round($item->cantidad * $item->precio_unitario - $item->descuento, 2),
            ]);
        }

        if ($pedido->costo_envio > 0) {
            $factura->detalles()->create([
                'descripcion' => 'Servicio de envío',
                'cantidad' => 1,
                'precio_unitario' => $pedido->costo_envio,
                'descuento' => 0,
                'total_linea' => $pedido->costo_envio,
            ]);
        }
    }
}