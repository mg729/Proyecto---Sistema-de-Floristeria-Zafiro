<?php

namespace App\Services;

use App\Models\Carrito;
use App\Models\CarritoItem;
use App\Models\Cliente;
use App\Models\Cupon;
use App\Models\DisenoPersonalizado;
use App\Models\Pedido;
use App\Models\Promocion;
use App\Models\Tienda;
use App\Models\TarifaEnvio;
use App\Models\VarianteArreglo;
use Illuminate\Validation\ValidationException;

class CarritoService
{
    public const ISV = 0.15;

    private const HORAS_VIGENCIA = 4;

    public function obtener(Cliente $cliente): ?Carrito
    {
        return Carrito::with('items')
            ->where('cliente_id', $cliente->id)
            ->where('expira_en', '>', now())
            ->latest('updated_at')
            ->first();
    }

    public function agregar(Cliente $cliente, array $datos): Carrito
    {
        $carritoActual = $this->obtener($cliente);
        $disenoId = $datos['diseno_personalizado_id'] ?? null;

        if ($disenoId) {
            $diseno = DisenoPersonalizado::findOrFail($disenoId);
            if ((int) $diseno->cliente_id !== (int) $cliente->id) {
                throw ValidationException::withMessages(['diseno_personalizado_id' => 'Ese diseño no es tuyo.']);
            }
            $tiendaId = $diseno->tienda_id;
        } else {
            $tiendaId = $datos['tienda_id']
                ?? $carritoActual?->tienda_id
                ?? Tienda::where('activo', true)->orderBy('id')->value('id');
        }

        if ($carritoActual && $carritoActual->items->isNotEmpty() && (int) $carritoActual->tienda_id !== (int) $tiendaId) {
            throw ValidationException::withMessages([
                'tienda_id' => 'Tu carrito ya tiene productos de otra tienda. Termina esa compra o vacíalo primero.',
            ]);
        }

        $carrito = Carrito::firstOrCreate(
            ['cliente_id' => $cliente->id, 'tienda_id' => $tiendaId],
            ['expira_en' => now()->addHours(self::HORAS_VIGENCIA)]
        );

        if ($carrito->expira_en->isPast()) {
            $carrito->items()->delete();
            $carrito->update(['cupon_id' => null]);
        }
        $carrito->update(['expira_en' => now()->addHours(self::HORAS_VIGENCIA)]);

        $filtro = [
            'carrito_id' => $carrito->id,
            'variante_arreglo_id' => $datos['variante_arreglo_id'] ?? null,
            'diseno_personalizado_id' => $disenoId,
        ];

        $item = CarritoItem::where($filtro)->first();
        if ($item) {
            $item->increment('cantidad', $datos['cantidad']);
        } else {
            CarritoItem::create($filtro + ['cantidad' => $datos['cantidad']]);
        }

        return $carrito->load('items');
    }

    public function actualizarItem(CarritoItem $item, array $datos): Carrito
    {
        $item->update($datos);
        $item->carrito->update(['expira_en' => now()->addHours(self::HORAS_VIGENCIA)]);

        return $item->carrito->load('items');
    }

    public function quitar(CarritoItem $item): Carrito
    {
        $carrito = $item->carrito;
        $item->delete();

        if ($carrito->items()->count() === 0) {
            $carrito->update(['cupon_id' => null]);
        }

        return $carrito->load('items');
    }

    public function aplicarCupon(Carrito $carrito, Cliente $cliente, string $codigo): void
    {
        $cupon = Cupon::where('codigo', strtoupper(trim($codigo)))->first();

        if (! $cupon) {
            throw ValidationException::withMessages(['codigo' => 'Ese cupón no existe.']);
        }

        $lineas = $this->calcularLineas($carrito);
        $subtotal = round(array_sum(array_column($lineas, 'total_linea')), 2);

        $error = $this->errorDeCupon($cupon, $cliente, $carrito->tienda_id, $subtotal);
        if ($error) {
            throw ValidationException::withMessages(['codigo' => $error]);
        }

        $carrito->update(['cupon_id' => $cupon->id]);
    }

    public function quitarCupon(Carrito $carrito): void
    {
        $carrito->update(['cupon_id' => null]);
    }

    public function resumen(?Carrito $carrito, string $tipo = 'domicilio', ?int $zonaId = null): array
    {
        if (! $carrito || $carrito->items->isEmpty()) {
            return [
                'carrito_id' => $carrito?->id,
                'tienda_id' => $carrito?->tienda_id,
                'items' => [],
                'cantidad_total' => 0,
                'cupon' => null,
                'cupon_invalido' => null,
                'cupon_mensaje' => null,
                'subtotal' => 0.0,
                'descuento_cupon' => 0.0,
                'envio_disponible' => true,
                'costo_envio' => 0.0,
                'isv' => 0.0,
                'total' => 0.0,
            ];
        }

        $lineas = $this->calcularLineas($carrito);
        $subtotal = round(array_sum(array_column($lineas, 'total_linea')), 2);

        $cupon = null;
        $cuponInvalido = null;
        $cuponMensaje = null;
        $descuentoCupon = 0.0;

        if ($carrito->cupon_id && $carrito->cupon) {
            $cliente = $carrito->cliente;
            $error = $this->errorDeCupon($carrito->cupon, $cliente, $carrito->tienda_id, $subtotal);
            if ($error) {
                $cuponMensaje = $error;
                $cuponInvalido = [
                    'id' => $carrito->cupon->id,
                    'codigo' => $carrito->cupon->codigo,
                    'descripcion' => $carrito->cupon->descripcion,
                ];
            } else {
                $descuentoCupon = $this->descuentoDeCupon($carrito->cupon, $subtotal);
                $cupon = [
                    'id' => $carrito->cupon->id,
                    'codigo' => $carrito->cupon->codigo,
                    'descripcion' => $carrito->cupon->descripcion,
                    'descuento' => $descuentoCupon,
                ];
            }
        }

        $envioDisponible = true;
        $costoEnvio = 0.0;
        if ($tipo === 'domicilio' && $zonaId) {
            $tarifa = TarifaEnvio::where('tienda_id', $carrito->tienda_id)
                ->where('zona_id', $zonaId)
                ->where('activo', true)
                ->whereHas('zona', fn ($q) => $q->where('activo', true))
                ->first();
            if ($tarifa) {
                $costoEnvio = (float) $tarifa->costo;
            } else {
                $envioDisponible = false;
            }
        }

        $isv = round(($subtotal - $descuentoCupon + $costoEnvio) * self::ISV, 2);
        $total = round($subtotal - $descuentoCupon + $costoEnvio + $isv, 2);

        return [
            'carrito_id' => $carrito->id,
            'tienda_id' => $carrito->tienda_id,
            'items' => $lineas,
            'cantidad_total' => (int) array_sum(array_column($lineas, 'cantidad')),
            'cupon' => $cupon,
            'cupon_invalido' => $cuponInvalido,
            'cupon_mensaje' => $cuponMensaje,
            'subtotal' => $subtotal,
            'descuento_cupon' => $descuentoCupon,
            'envio_disponible' => $envioDisponible,
            'costo_envio' => $costoEnvio,
            'isv' => $isv,
            'total' => $total,
        ];
    }
    private function calcularLineas(Carrito $carrito): array
    {
        $carrito->loadMissing([
            'items.variante.arreglo.imagenes',
            'items.variante.arreglo.ocasiones',
            'items.variante.tamano',
            'items.variante.recetaItems.insumo',
            'items.diseno.base',
            'items.diseno.componentes.insumo',
        ]);

        $lineas = [];

        foreach ($carrito->items as $item) {
            if ($item->variante) {
                $linea = $this->lineaDeArreglo($item, $item->variante, $carrito->tienda_id);
            } elseif ($item->diseno) {
                $linea = $this->lineaDeDiseno($item, $item->diseno);
            } else {
                continue;
            }

            $linea['total_linea'] = round($linea['precio_unitario'] * $item->cantidad - $linea['descuento'], 2);
            $lineas[] = $linea;
        }

        return $lineas;
    }

    private function lineaDeArreglo(CarritoItem $item, VarianteArreglo $variante, int $tiendaId): array
    {
        $arreglo = $variante->arreglo;
        $precio = (float) $variante->precio;
        $bruto = round($precio * $item->cantidad, 2);

        $ocasionIds = $arreglo->ocasiones->pluck('id');

        $promociones = Promocion::vigentes()
            ->where(function ($q) use ($arreglo, $ocasionIds) {
                $q->whereHas('arreglos', fn ($a) => $a->where('arreglos.id', $arreglo->id));
                if ($ocasionIds->isNotEmpty()) {
                    $q->orWhereIn('ocasion_id', $ocasionIds);
                }
            })
            ->where(fn ($q) => $q->whereNull('tienda_id')->orWhere('tienda_id', $tiendaId))
            ->get();

        $mejor = null;
        $descuento = 0.0;
        foreach ($promociones as $promo) {
            $monto = $promo->tipo_descuento === 'porcentaje'
                ? round($bruto * (float) $promo->valor / 100, 2)
                : min((float) $promo->valor, $bruto);
            if ($monto > $descuento) {
                $descuento = $monto;
                $mejor = $promo;
            }
        }

        return $this->base($item) + [
                'tipo' => 'arreglo',
                'descripcion' => $arreglo->nombre . ' · ' . ($variante->tamano->nombre ?? ''),
                'imagen' => ($foto = $arreglo->imagenes->sortBy('orden')->first()) ? asset($foto->ruta) : null,
                'precio_unitario' => $precio,
                'promocion_id' => $mejor?->id,
                'promocion' => $mejor?->nombre,
                'descuento' => $descuento,
                'receta' => $variante->recetaItems->map(fn ($r) => [
                    'insumo' => $r->insumo->nombre,
                    'cantidad' => (float) $r->cantidad,
                ])->values()->all(),
            ];
    }

    private function lineaDeDiseno(CarritoItem $item, DisenoPersonalizado $diseno): array
    {
        $precio = (float) $diseno->base->precio_componente;
        $receta = [['insumo' => $diseno->base->nombre, 'cantidad' => 1.0]];

        foreach ($diseno->componentes as $c) {
            $precio += (float) $c->cantidad * (float) $c->insumo->precio_componente;
            $receta[] = ['insumo' => $c->insumo->nombre, 'cantidad' => (float) $c->cantidad];
        }

        return $this->base($item) + [
                'tipo' => 'diseno',
                'descripcion' => $diseno->nombre,
                'imagen' => $this->urlImagen($diseno->imagen_previa, true),
                'precio_unitario' => round($precio, 2),
                'promocion_id' => null,
                'promocion' => null,
                'descuento' => 0.0,
                'receta' => $receta,
            ];
    }

    private function urlImagen(?string $ruta, bool $esDiseno = false): ?string
    {
        if (! $ruta) {
            return null;
        }

        return $esDiseno ? asset('storage/' . $ruta) : asset($ruta);
    }

    private function base(CarritoItem $item): array
    {
        return [
            'id' => $item->id,
            'variante_arreglo_id' => $item->variante_arreglo_id,
            'diseno_personalizado_id' => $item->diseno_personalizado_id,
            'cantidad' => (int) $item->cantidad,
            'plantilla_tarjeta_id' => $item->plantilla_tarjeta_id,
            'dedicatoria_para' => $item->dedicatoria_para,
            'dedicatoria_mensaje' => $item->dedicatoria_mensaje,
            'dedicatoria_firma' => $item->dedicatoria_firma,
        ];
    }

    private function errorDeCupon(Cupon $cupon, Cliente $cliente, int $tiendaId, float $subtotal): ?string
    {
        if (! $cupon->activo || $cupon->fecha_inicio->isFuture() || $cupon->fecha_fin->isPast()) {
            return 'El cupón no está vigente.';
        }

        if ($cupon->tienda_id !== null && (int) $cupon->tienda_id !== $tiendaId) {
            return 'El cupón no aplica en esta tienda.';
        }

        if ($subtotal < (float) $cupon->monto_minimo) {
            return 'Este cupón pide una compra mínima de L ' . number_format((float) $cupon->monto_minimo, 2) . '.';
        }

        $usos = Pedido::where('cupon_id', $cupon->id)
            ->whereHas('estado', fn ($q) => $q->where('slug', '!=', 'cancelado'));

        if ($cupon->usos_maximos !== null && (clone $usos)->count() >= $cupon->usos_maximos) {
            return 'Este cupón ya se agotó.';
        }

        if ((clone $usos)->where('cliente_id', $cliente->id)->count() >= $cupon->usos_por_cliente) {
            return 'Ya usaste este cupón el máximo de veces.';
        }

        return null;
    }

    private function descuentoDeCupon(Cupon $cupon, float $subtotal): float
    {
        return $cupon->tipo_descuento === 'porcentaje'
            ? round($subtotal * (float) $cupon->valor / 100, 2)
            : round(min((float) $cupon->valor, $subtotal), 2);
    }
}
