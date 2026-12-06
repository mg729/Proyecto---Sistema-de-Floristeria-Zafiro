<?php

namespace App\Services;

use App\Exceptions\FacturacionException;
use App\Models\Carrito;
use App\Models\Cliente;
use App\Models\Direccion;
use App\Models\Entrega;
use App\Models\EstadoPedido;
use App\Models\HistorialEstadoPedido;
use App\Models\MetodoPago;
use App\Models\Pago;
use App\Models\Pedido;
use App\Models\PedidoItem;
use App\Models\Tienda;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CheckoutService
{
    public function __construct(
        private CarritoService $carritos,
        private AgendaService $agenda,
        private AlmacenamientoSeguroService $almacenamiento,
    ) {
    }

    public function procesar(Cliente $cliente, User $usuario, array $d): Pedido
    {
        return DB::transaction(function () use ($cliente, $usuario, $d) {
            $carrito = Carrito::where('cliente_id', $cliente->id)
                ->where('expira_en', '>', now())
                ->latest('updated_at')
                ->lockForUpdate()
                ->first();

            if (! $carrito || $carrito->items()->count() === 0) {
                throw ValidationException::withMessages([
                    'carrito' => 'Tu carrito está vacío o ya venció. Agrega tus productos otra vez.',
                ]);
            }

            $tienda = Tienda::whereKey($carrito->tienda_id)->lockForUpdate()->firstOrFail();

            $esDomicilio = $d['tipo'] === 'domicilio';
            $zonaId = $esDomicilio ? (int) $d['zona_id'] : null;
            $resumen = $this->carritos->resumen($carrito, $d['tipo'], $zonaId);

            if ($esDomicilio && ! $resumen['envio_disponible']) {
                throw ValidationException::withMessages([
                    'zona_id' => 'Esa tienda no hace envíos a la zona escogida.',
                ]);
            }

            if ($carrito->cupon_id && $resumen['cupon_mensaje']) {
                throw ValidationException::withMessages([
                    'carrito' => 'Tu cupón ya no es válido: ' . $resumen['cupon_mensaje'] . ' Quítalo en el carrito para seguir.',
                ]);
            }

            $this->agenda->verificarCupo($tienda->id, (int) $d['turno_entrega_id'], $d['fecha_entrega']);

            $estadoPendienteId = EstadoPedido::where('slug', 'pendiente')->value('id');
            $ultimoCodigo = Pedido::where('tienda_id', $tienda->id)->max('codigo');
            $secuencia = $ultimoCodigo ? ((int) substr($ultimoCodigo, -6)) + 1 : 1;

            $pedido = Pedido::create([
                'codigo' => sprintf('PED-%s-%06d', $tienda->codigo, $secuencia),
                'cliente_id' => $cliente->id,
                'tienda_id' => $tienda->id,
                'estado_pedido_id' => $estadoPendienteId,
                'cupon_id' => $resumen['cupon']['id'] ?? null,
                'subtotal' => $resumen['subtotal'],
                'descuento_cupon' => $resumen['descuento_cupon'],
                'costo_envio' => $resumen['costo_envio'],
                'isv' => $resumen['isv'],
                'total' => $resumen['total'],
                'notas_cliente' => $d['notas_cliente'] ?? null,
                'fecha_limite_pago' => null,
            ]);

            foreach ($resumen['items'] as $linea) {
                PedidoItem::create([
                    'pedido_id' => $pedido->id,
                    'variante_arreglo_id' => $linea['variante_arreglo_id'],
                    'diseno_personalizado_id' => $linea['diseno_personalizado_id'],
                    'descripcion' => mb_substr($linea['descripcion'], 0, 200),
                    'cantidad' => $linea['cantidad'],
                    'precio_unitario' => $linea['precio_unitario'],
                    'promocion_id' => $linea['promocion_id'],
                    'descuento' => $linea['descuento'],
                    'plantilla_tarjeta_id' => $linea['plantilla_tarjeta_id'],
                    'dedicatoria_para' => $linea['dedicatoria_para'],
                    'dedicatoria_mensaje' => $linea['dedicatoria_mensaje'],
                    'dedicatoria_firma' => $linea['dedicatoria_firma'],
                ]);
            }

            Entrega::create([
                'pedido_id' => $pedido->id,
                'tipo' => $d['tipo'],
                'zona_id' => $zonaId,
                'turno_entrega_id' => $d['turno_entrega_id'],
                'fecha_entrega' => $d['fecha_entrega'],
                'nombre_destinatario' => $d['nombre_destinatario'],
                'telefono_destinatario' => $d['telefono_destinatario'],
                'direccion_entrega' => $esDomicilio ? $d['direccion_entrega'] : null,
                'referencias' => $d['referencias'] ?? null,
                'es_sorpresa' => (bool) ($d['es_sorpresa'] ?? false),
            ]);

            HistorialEstadoPedido::create([
                'pedido_id' => $pedido->id,
                'estado_pedido_id' => $estadoPendienteId,
                'user_id' => $usuario->id,
                'comentario' => 'Pedido agendado. El pago se habilitará cuando el taller termine el armado.',
            ]);

            $this->guardarDatosDelCliente($cliente, $d, $zonaId);

            $carrito->delete();

            return $pedido->load(['items', 'entrega', 'estado']);
        });
    }

    public function pagar(Pedido $pedido, Cliente $cliente, User $usuario, array $d, ?UploadedFile $comprobante = null): Pedido
    {
        return DB::transaction(function () use ($pedido, $cliente, $usuario, $d, $comprobante) {
            $pedido = Pedido::with('estado')->whereKey($pedido->id)->lockForUpdate()->firstOrFail();

            abort_unless((int) $pedido->cliente_id === (int) $cliente->id, 403, 'Ese pedido no es tuyo.');

            if ($pedido->estado->slug !== 'listo_para_entregar') {
                throw ValidationException::withMessages([
                    'pedido' => 'El pago solo se habilita cuando el pedido está listo para entregar.',
                ]);
            }

            $metodo = MetodoPago::where('activo', true)->find($d['metodo_pago_id']);
            if (! $metodo) {
                throw ValidationException::withMessages(['metodo_pago_id' => 'Ese método de pago no está disponible.']);
            }

            // Efectivo: se cobra al entregar. El pago queda pendiente, el pedido no cambia y no se factura todavía
            if ($metodo->slug === 'efectivo') {
                if ($this->pagoEfectivoPendiente($pedido)) {
                    throw ValidationException::withMessages(['pedido' => 'Este pedido ya se pagará en efectivo al entregarlo.']);
                }

                Pago::create([
                    'pedido_id' => $pedido->id,
                    'metodo_pago_id' => $metodo->id,
                    'monto' => $pedido->total,
                    'estado' => 'pendiente',
                ]);

                HistorialEstadoPedido::create([
                    'pedido_id' => $pedido->id,
                    'estado_pedido_id' => $pedido->estado_pedido_id,
                    'user_id' => $usuario->id,
                    'comentario' => 'Pagará en efectivo al recibir el pedido.',
                ]);

                return $pedido->fresh(['items', 'entrega', 'pagos.metodoPago', 'estado', 'factura']);
            }

            // Si antes había escogido efectivo y ahora paga por otro medio, se anula ese pago pendiente
            $this->pagoEfectivoPendiente($pedido)?->delete();

            $esTarjeta = $metodo->slug === 'tarjeta';
            $pagoDatos = $esTarjeta
                ? $this->simularTarjeta($d)
                : [
                    'estado' => 'aprobado',
                    'referencia' => 'PAG-' . str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT),
                    'ultimos4' => null,
                    'marca' => null,
                ];

            $comprobanteRuta = null;
            if ($metodo->requiere_comprobante) {
                if (! $comprobante) {
                    throw ValidationException::withMessages(['comprobante' => 'Sube el comprobante de la transferencia.']);
                }
                $comprobanteRuta = $this->almacenamiento->guardarImagen($comprobante, 'comprobantes', 'comprobante');
            }

            $estadoPagadoId = EstadoPedido::where('slug', 'pagado')->value('id');

            Pago::create([
                'pedido_id' => $pedido->id,
                'metodo_pago_id' => $metodo->id,
                'monto' => $pedido->total,
                'estado' => $pagoDatos['estado'],
                'referencia' => $pagoDatos['referencia'],
                'tarjeta_ultimos4' => $pagoDatos['ultimos4'],
                'tarjeta_marca' => $pagoDatos['marca'],
                'comprobante' => $comprobanteRuta,
                'fecha_pago' => now(),
            ]);

            $pedido->update(['estado_pedido_id' => $estadoPagadoId]);

            HistorialEstadoPedido::create([
                'pedido_id' => $pedido->id,
                'estado_pedido_id' => $estadoPagadoId,
                'user_id' => $usuario->id,
                'comentario' => "Pago registrado ({$metodo->nombre}).",
            ]);

            try {
                app(FacturacionService::class)->emitir($pedido->id);
            } catch (FacturacionException $e) {
                throw ValidationException::withMessages(['pedido' => $e->getMessage()]);
            }

            return $pedido->fresh(['items', 'entrega', 'pagos.metodoPago', 'estado', 'factura']);
        });
    }

    // El pago en efectivo que todavía no se ha cobrado (o null). Lo usa también el I5.
    public function pagoEfectivoPendiente(Pedido $pedido): ?Pago
    {
        return $pedido->pagos()
            ->where('estado', 'pendiente')
            ->whereHas('metodoPago', fn ($q) => $q->where('slug', 'efectivo'))
            ->lockForUpdate()
            ->first();
    }

    // I5 lo llama al entregar (repartidor o retiro en tienda), dentro de su transacción:
    // aprueba el pago en efectivo, pasa el pedido a Pagado y emite la factura. Si no hay efectivo pendiente, no hace nada.
    public function confirmarPagoEfectivo(Pedido $pedido, User $usuario): void
    {
        $pago = $this->pagoEfectivoPendiente($pedido);
        if (! $pago) {
            return;
        }

        $pago->update([
            'estado' => 'aprobado',
            'referencia' => 'EFE-' . str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT),
            'fecha_pago' => now(),
        ]);

        $estadoPagadoId = EstadoPedido::where('slug', 'pagado')->value('id');
        $pedido->update(['estado_pedido_id' => $estadoPagadoId]);

        HistorialEstadoPedido::create([
            'pedido_id' => $pedido->id,
            'estado_pedido_id' => $estadoPagadoId,
            'user_id' => $usuario->id,
            'comentario' => 'Pago en efectivo recibido al entregar.',
        ]);

        try {
            app(FacturacionService::class)->emitir($pedido->id);
        } catch (FacturacionException $e) {
            throw ValidationException::withMessages(['pedido' => $e->getMessage()]);
        }
    }

    // Cancela un pedido que todavía no se pagó. $usuario es null cuando lo cancela el sistema (plazo vencido).
    // OJO: los insumos que ya se descontaron al armar NO se devuelven solos; si hace falta, el I5 los registra como merma.
    public function cancelar(Pedido $pedido, ?User $usuario, string $motivo): Pedido
    {
        return DB::transaction(function () use ($pedido, $usuario, $motivo) {
            $pedido = Pedido::with('estado')->whereKey($pedido->id)->lockForUpdate()->firstOrFail();

            if (! in_array($pedido->estado->slug, ['pendiente', 'en_armado', 'listo_para_entregar'], true)) {
                throw ValidationException::withMessages([
                    'pedido' => 'Solo se pueden cancelar pedidos que todavía no están pagados ni en camino.',
                ]);
            }

            if ($pedido->pagos()->where('estado', 'aprobado')->exists()) {
                throw ValidationException::withMessages(['pedido' => 'Este pedido ya tiene un pago aprobado.']);
            }

            $estadoCanceladoId = EstadoPedido::where('slug', 'cancelado')->value('id');
            $motivo = mb_substr(trim($motivo), 0, 255);

            // El efectivo que estaba por cobrarse ya no se va a cobrar
            $pedido->pagos()->where('estado', 'pendiente')->update(['estado' => 'rechazado']);

            $pedido->update([
                'estado_pedido_id' => $estadoCanceladoId,
                'motivo_cancelacion' => $motivo,
            ]);

            HistorialEstadoPedido::create([
                'pedido_id' => $pedido->id,
                'estado_pedido_id' => $estadoCanceladoId,
                'user_id' => $usuario?->id,
                'comentario' => mb_substr('Pedido cancelado: ' . $motivo, 0, 255),
            ]);

            return $pedido->fresh(['estado']);
        });
    }

    // Cancela los pedidos listos que pasaron su plazo de pago. Los de efectivo se saltan: se pagan al entregar.
    public function cancelarVencidos(): int
    {
        $ids = Pedido::whereHas('estado', fn ($q) => $q->where('slug', 'listo_para_entregar'))
            ->whereNotNull('fecha_limite_pago')
            ->where('fecha_limite_pago', '<', now())
            ->whereDoesntHave('pagos', fn ($q) => $q->where('estado', 'pendiente'))
            ->pluck('id');

        $cancelados = 0;
        foreach ($ids as $id) {
            try {
                $this->cancelar(Pedido::findOrFail($id), null, 'No se pagó dentro del plazo.');
                $cancelados++;
            } catch (ValidationException) {
                // Otro proceso lo movió mientras tanto; se deja como está
            }
        }

        return $cancelados;
    }

    private function simularTarjeta(array $d): array
    {
        $numero = preg_replace('/\D/', '', (string) ($d['tarjeta_numero'] ?? ''));
        [$mes, $anio] = array_map('intval', explode('/', (string) ($d['tarjeta_vence'] ?? '00/00')) + [0, 0]);

        $vence = Carbon::create(2000 + $anio, max($mes, 1), 1)->endOfMonth();
        if ($vence->isPast()) {
            throw ValidationException::withMessages(['tarjeta_vence' => 'La tarjeta está vencida.']);
        }

        if (strlen($numero) < 13 || ! $this->luhnValido($numero)) {
            throw ValidationException::withMessages(['tarjeta_numero' => 'El número de tarjeta no es válido.']);
        }

        if (str_ends_with($numero, '0002')) {
            throw ValidationException::withMessages(['tarjeta_numero' => 'El banco rechazó la tarjeta. Prueba con otra.']);
        }

        $marca = match (true) {
            str_starts_with($numero, '4') => 'Visa',
            (bool) preg_match('/^(5[1-5]|2[2-7])/', $numero) => 'Mastercard',
            (bool) preg_match('/^3[47]/', $numero) => 'Amex',
            default => 'Tarjeta',
        };

        return [
            'estado' => 'aprobado',
            'referencia' => 'AUT-' . str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT),
            'ultimos4' => substr($numero, -4),
            'marca' => $marca,
        ];
    }

    private function luhnValido(string $numero): bool
    {
        $suma = 0;
        $alternar = false;

        for ($i = strlen($numero) - 1; $i >= 0; $i--) {
            $digito = (int) $numero[$i];
            if ($alternar) {
                $digito *= 2;
                if ($digito > 9) {
                    $digito -= 9;
                }
            }
            $suma += $digito;
            $alternar = ! $alternar;
        }

        return $suma % 10 === 0;
    }


    private function guardarDatosDelCliente(Cliente $cliente, array $d, ?int $zonaId): void
    {
        $fiscales = array_filter([
            'rtn' => $d['rtn'] ?? null,
            'nombre_facturacion' => $d['nombre_facturacion'] ?? null,
        ]);
        if ($fiscales) {
            $cliente->update($fiscales);
        }

        if (($d['guardar_direccion'] ?? false) && $d['tipo'] === 'domicilio') {
            Direccion::create([
                'cliente_id' => $cliente->id,
                'zona_id' => $zonaId,
                'alias' => $d['alias_direccion'] ?? 'Nueva dirección',
                'nombre_contacto' => $d['nombre_destinatario'],
                'telefono_contacto' => $d['telefono_destinatario'],
                'direccion_exacta' => $d['direccion_entrega'],
                'referencias' => $d['referencias'] ?? null,
                'es_principal' => ! $cliente->direcciones()->exists(),
            ]);
        }
    }
}
