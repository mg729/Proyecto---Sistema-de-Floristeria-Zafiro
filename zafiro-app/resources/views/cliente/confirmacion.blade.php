@extends('layouts.publico')

@section('title', 'Pedido ' . $pedido->codigo . ' · Floristería Zafiro')

@php
    $entrega = $pedido->entrega;
    $pago = $pedido->pagos->last();
    $esDomicilio = $entrega->tipo === 'domicilio';
    $textoPago = ['aprobado' => 'Aprobado', 'pendiente' => 'Pendiente de confirmar', 'rechazado' => 'Rechazado'];
@endphp

@section('content')
    <div class="container py-5" style="max-width: 860px">
        <div class="text-center mb-4">
            <h1 class="h2">¡Gracias por tu pedido!</h1>
            <p class="lead mb-1">Tu número de pedido es <strong>{{ $pedido->codigo }}</strong></p>
            <x-estado-pedido :estado="$pedido->estado->slug" />
        </div>

        @if ($pago && $pago->estado === 'pendiente' && $pago->metodoPago->requiere_comprobante)
            <x-alerta tipo="advertencia" titulo="Estamos revisando tu transferencia">
                Recibimos tu comprobante. Confirmaremos el pago
                @if ($pedido->fecha_limite_pago)
                    antes del {{ $pedido->fecha_limite_pago->translatedFormat('d \d\e F, H:i') }}
                @endif
                y empezaremos a armar tu pedido.
            </x-alerta>
        @elseif ($pago && $pago->estado === 'pendiente')
            <x-alerta tipo="info" titulo="Pagas al recibir">
                Tendrás que pagar {{ $pedido->total ? 'L ' . number_format($pedido->total, 2) : '' }} en efectivo
                {{ $esDomicilio ? 'cuando te entreguen' : 'cuando retires' }} tu pedido.
            </x-alerta>
        @endif

        <div class="row g-4 mt-1">
            <div class="col-md-7">
                <div class="card zf-tarjeta mb-3">
                    <div class="card-body">
                        <h2 class="h5">Lo que pediste</h2>
                        <ul class="list-unstyled mb-0">
                            @foreach ($pedido->items as $item)
                                <li class="py-2 border-bottom">
                                    <div class="d-flex justify-content-between">
                                        <span>{{ $item->cantidad }} × {{ $item->descripcion }}</span>
                                        <span>L {{ number_format($item->precio_unitario * $item->cantidad - $item->descuento, 2) }}</span>
                                    </div>
                                    @if ($item->dedicatoria_mensaje)
                                        <div class="small text-muted fst-italic">
                                            “{{ $item->dedicatoria_mensaje }}”
                                            @if ($item->dedicatoria_firma) — {{ $item->dedicatoria_firma }} @endif
                                        </div>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>

                <div class="card zf-tarjeta">
                    <div class="card-body">
                        <h2 class="h5">{{ $esDomicilio ? 'Entrega a domicilio' : 'Retiro en tienda' }}</h2>
                        <p class="mb-1">
                            <strong>{{ $entrega->fecha_entrega->translatedFormat('l d \d\e F \d\e Y') }}</strong><br>
                            {{ $entrega->turno->nombre }} · {{ substr($entrega->turno->hora_inicio, 0, 5) }} a {{ substr($entrega->turno->hora_fin, 0, 5) }}
                        </p>
                        <p class="mb-0 small">
                            {{ $entrega->nombre_destinatario }} · {{ $entrega->telefono_destinatario }}<br>
                            @if ($esDomicilio)
                                {{ $entrega->direccion_entrega }}@if ($entrega->zona), {{ $entrega->zona->nombre }}@endif
                                @if ($entrega->referencias)<br><span class="text-muted">{{ $entrega->referencias }}</span>@endif
                            @else
                                {{ $pedido->tienda->nombre }} · {{ $pedido->tienda->direccion }}
                            @endif
                        </p>
                    </div>
                </div>
            </div>

            <div class="col-md-5">
                <div class="card zf-tarjeta">
                    <div class="card-body">
                        <h2 class="h5">Pago</h2>
                        <div class="d-flex justify-content-between"><span>Subtotal</span><span>L {{ number_format($pedido->subtotal, 2) }}</span></div>
                        @if ($pedido->descuento_cupon > 0)
                            <div class="d-flex justify-content-between text-success">
                                <span>Cupón {{ $pedido->cupon?->codigo }}</span><span>−L {{ number_format($pedido->descuento_cupon, 2) }}</span>
                            </div>
                        @endif
                        <div class="d-flex justify-content-between"><span>Envío</span><span>L {{ number_format($pedido->costo_envio, 2) }}</span></div>
                        <div class="d-flex justify-content-between"><span>ISV</span><span>L {{ number_format($pedido->isv, 2) }}</span></div>
                        <hr>
                        <div class="d-flex justify-content-between fs-5"><strong>Total</strong><strong>L {{ number_format($pedido->total, 2) }}</strong></div>

                        @if ($pago)
                            <hr>
                            <div class="small">
                                {{ $pago->metodoPago->nombre }}
                                @if ($pago->tarjeta_ultimos4) · {{ $pago->tarjeta_marca }} terminada en {{ $pago->tarjeta_ultimos4 }} @endif
                                <br>
                                <span class="text-muted">{{ $textoPago[$pago->estado] ?? $pago->estado }}@if ($pago->referencia) · Ref. {{ $pago->referencia }}@endif</span>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="text-center mt-4">
            <a class="btn zf-boton-principal" href="{{ route('catalogo') }}">Seguir comprando</a>
        </div>
    </div>
@endsection
