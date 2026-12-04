<?php

namespace App\Services;

use App\Exceptions\FacturacionException;
use App\Models\AutorizacionCai;
use App\Models\Factura;
use App\Models\FacturaDetalle;
use App\Support\MontoEnLetras;
use Illuminate\Support\Facades\DB;

class FacturacionService
{
    public function emitir(int $pedidoId): Factura
    {
        return DB::transaction(function () use ($pedidoId) {
            $pedido = DB::table('pedidos')->where('id', $pedidoId)->lockForUpdate()->first();

            if (! $pedido) {
                throw new FacturacionException('El pedido no existe.');
            }

            $estado = DB::table('estados_pedido')->where('id', $pedido->estado_pedido_id)->value('slug');

            if ($estado !== 'pagado') {
                throw new FacturacionException('Solo se puede facturar un pedido en estado Pagado.');
            }

            if (Factura::where('pedido_id', $pedido->id)->exists()) {
                throw new FacturacionException('Este pedido ya tiene factura.');
            }

            if (! DB::table('pagos')->where('pedido_id', $pedido->id)->where('estado', 'aprobado')->exists()) {
                throw new FacturacionException('El pedido no tiene un pago aprobado.');
            }

            $cai = $this->caiVigente($pedido->tienda_id);
            $correlativo = max($cai->ultimo_correlativo + 1, $cai->rango_inicial);

            if ($correlativo > $cai->rango_final) {
                throw new FacturacionException('El CAI de la tienda agotó su rango. Hay que registrar uno nuevo.');
            }

            $cliente = DB::table('clientes')
                ->join('users', 'users.id', '=', 'clientes.user_id')
                ->where('clientes.id', $pedido->cliente_id)
                ->first(['clientes.rtn', 'clientes.nombre_facturacion', 'users.nombre', 'users.apellido']);

            $factura = Factura::create([
                'autorizacion_cai_id' => $cai->id,
                'pedido_id' => $pedido->id,
                'numero_factura' => sprintf('%s-%s-01-%08d', $cai->codigo_establecimiento, $cai->codigo_punto, $correlativo),
                'correlativo' => $correlativo,
                'fecha_emision' => now(),
                'cliente_nombre' => $cliente->rtn && $cliente->nombre_facturacion
                    ? $cliente->nombre_facturacion
                    : "{$cliente->nombre} {$cliente->apellido}",
                'cliente_rtn' => $cliente->rtn,
                'importe_exento' => 0,
                'importe_gravado_15' => round($pedido->subtotal - $pedido->descuento_cupon + $pedido->costo_envio, 2),
                'descuento' => $pedido->descuento_cupon,
                'isv_15' => $pedido->isv,
                'total' => $pedido->total,
                'total_en_letras' => MontoEnLetras::convertir($pedido->total),
                'estado' => 'emitida',
            ]);

            $this->crearDetalles($factura->id, $pedido);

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
        $cai = AutorizacionCai::query()
            ->select('autorizaciones_cai.*', 'puntos_emision.codigo as codigo_punto', 'tiendas.codigo_establecimiento')
            ->join('puntos_emision', 'puntos_emision.id', '=', 'autorizaciones_cai.punto_emision_id')
            ->join('tiendas', 'tiendas.id', '=', 'puntos_emision.tienda_id')
            ->join('tipos_documento_fiscal', 'tipos_documento_fiscal.id', '=', 'autorizaciones_cai.tipo_documento_fiscal_id')
            ->where('puntos_emision.tienda_id', $tiendaId)
            ->where('puntos_emision.activo', true)
            ->where('autorizaciones_cai.activo', true)
            ->where('tipos_documento_fiscal.codigo', '01')
            ->whereColumn('autorizaciones_cai.ultimo_correlativo', '<', 'autorizaciones_cai.rango_final')
            ->whereDate('autorizaciones_cai.fecha_autorizacion', '<=', today())
            ->whereDate('autorizaciones_cai.fecha_limite_emision', '>=', today())
            ->orderBy('autorizaciones_cai.fecha_limite_emision')
            ->lockForUpdate()
            ->first();

        if (! $cai) {
            throw new FacturacionException('La tienda no tiene un CAI vigente para facturar.');
        }

        return $cai;
    }

    private function crearDetalles(int $facturaId, object $pedido): void
    {
        $items = DB::table('pedido_items')->where('pedido_id', $pedido->id)->get();

        foreach ($items as $item) {
            FacturaDetalle::create([
                'factura_id' => $facturaId,
                'descripcion' => $item->descripcion,
                'cantidad' => $item->cantidad,
                'precio_unitario' => $item->precio_unitario,
                'descuento' => $item->descuento,
                'total_linea' => round($item->cantidad * $item->precio_unitario - $item->descuento, 2),
            ]);
        }

        if ($pedido->costo_envio > 0) {
            FacturaDetalle::create([
                'factura_id' => $facturaId,
                'descripcion' => 'Servicio de envío',
                'cantidad' => 1,
                'precio_unitario' => $pedido->costo_envio,
                'descuento' => 0,
                'total_linea' => $pedido->costo_envio,
            ]);
        }
    }
}