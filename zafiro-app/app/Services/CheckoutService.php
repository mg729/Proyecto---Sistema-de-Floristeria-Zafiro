<?php

namespace App\Services;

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
    ) {
    }
    public function procesar(Cliente $cliente, User $usuario, array $d, ?UploadedFile $comprobante = null): Pedido
    {
        return DB::transaction(function () use ($cliente, $usuario, $d, $comprobante) {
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

            $metodo = MetodoPago::where('activo', true)->find($d['metodo_pago_id']);
            if (! $metodo) {
                throw ValidationException::withMessages(['metodo_pago_id' => 'Ese método de pago no está disponible.']);
            }

            $esTarjeta = $metodo->slug === 'tarjeta';
            $pago = $esTarjeta
                ? $this->simularTarjeta($d)
                : ['estado' => 'pendiente', 'referencia' => null, 'ultimos4' => null, 'marca' => null];

            $comprobanteRuta = null;
            if ($metodo->requiere_comprobante) {
                if (! $comprobante) {
                    throw ValidationException::withMessages(['comprobante' => 'Sube el comprobante de la transferencia.']);
                }
                $comprobanteRuta = $this->guardarComprobante($comprobante);
            }

            $estados = EstadoPedido::pluck('id', 'slug');
            $pagado = $pago['estado'] === 'aprobado';
            $secuencia = Pedido::where('tienda_id', $tienda->id)->count() + 1;

            $pedido = Pedido::create([
                'codigo' => sprintf('PED-%s-%06d', $tienda->codigo, $secuencia),
                'cliente_id' => $cliente->id,
                'tienda_id' => $tienda->id,
                'estado_pedido_id' => $pagado ? $estados['pagado'] : $estados['pendiente'],
                'cupon_id' => $resumen['cupon']['id'] ?? null,
                'subtotal' => $resumen['subtotal'],
                'descuento_cupon' => $resumen['descuento_cupon'],
                'costo_envio' => $resumen['costo_envio'],
                'isv' => $resumen['isv'],
                'total' => $resumen['total'],
                'notas_cliente' => $d['notas_cliente'] ?? null,
                // La transferencia tiene 24 horas para confirmarse
                'fecha_limite_pago' => $metodo->requiere_comprobante ? now()->addHours(24) : null,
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

            Pago::create([
                'pedido_id' => $pedido->id,
                'metodo_pago_id' => $metodo->id,
                'monto' => $pedido->total,
                'estado' => $pago['estado'],
                'referencia' => $pago['referencia'],
                'tarjeta_ultimos4' => $pago['ultimos4'],
                'tarjeta_marca' => $pago['marca'],
                'comprobante' => $comprobanteRuta,
                'fecha_pago' => $pagado ? now() : null,
            ]);

            HistorialEstadoPedido::create([
                'pedido_id' => $pedido->id,
                'estado_pedido_id' => $estados['pendiente'],
                'user_id' => $usuario->id,
                'comentario' => 'Pedido creado desde el checkout.',
            ]);
            if ($pagado) {
                HistorialEstadoPedido::create([
                    'pedido_id' => $pedido->id,
                    'estado_pedido_id' => $estados['pagado'],
                    'user_id' => $usuario->id,
                    'comentario' => 'Pago con tarjeta aprobado.',
                ]);
            }

            $this->guardarDatosDelCliente($cliente, $d, $zonaId);

            $this->conectarServiciosDeOtros($pedido);

            $carrito->delete();

            return $pedido->load(['items', 'entrega', 'pagos']);
        });
    }

    /**
     * AQUÍ SE CONECTAN LOS SERVICIOS DE LOS OTROS (distribución, sección 6):
     *
     *  - I5 -> InventarioService: verificar el stock de la tienda y descontarlo
     *          según la receta de cada línea de $pedido->items.
     *  - I1 -> FacturaService: emitir la factura SAR de $pedido
     *          (cuando el pago es con tarjeta, o cuando se confirme la transferencia).
     *
     * Mientras no existan, el checkout termina en "pedido creado".
     * Al conectarlos, se llaman desde este método y siguen dentro de la transacción.
     */
    private function conectarServiciosDeOtros(Pedido $pedido): void
    {
        // I5 -> InventarioService: verifica el stock de la tienda y descuenta las recetas (PEPS)
        //app(InventarioService::class)->consumirPedido($pedido);

        if ($pedido->pagos()->where('estado', 'aprobado')->exists()) {
            try {
                app(\App\Services\FacturacionService::class)->emitir($pedido->id);
            } catch (\App\Exceptions\FacturacionException $e) {
                throw ValidationException::withMessages(['carrito' => $e->getMessage()]);
            }
        }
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

    /**
     * Guarda el comprobante fuera de la carpeta pública y con nombre aleatorio.
     * Cuando el I5 entregue AlmacenamientoSeguroService, se cambia solo este método.
     */
    private function guardarComprobante(UploadedFile $archivo): string
    {
        return $archivo->store('comprobantes');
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
