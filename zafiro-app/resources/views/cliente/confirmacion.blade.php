@extends('layouts.publico')

@section('title', 'Pedido ' . $pedido->codigo . ' · Floristería Zafiro')

@php
    $entrega = $pedido->entrega;
    $pago = $pedido->pagos->sortByDesc('id')->first();
    $esDomicilio = $entrega->tipo === 'domicilio';
    $textoPago = ['aprobado' => 'Aprobado', 'pendiente' => 'Pendiente de cobrar', 'rechazado' => 'Rechazado'];
    $efectivoPendiente = $pago && $pago->estado === 'pendiente' && $pago->metodoPago->slug === 'efectivo';
    $notasMetodo = [
        'efectivo' => 'Pagas al recibir tu pedido.',
        'tarjeta' => 'Se cobra en el momento.',
        'transferencia' => 'Sube la foto de tu comprobante.',
    ];
@endphp

@section('content')
    <div class="container py-5" style="max-width: 860px">
        <div class="text-center mb-4">
            <h1 class="h2">¡Gracias por tu pedido!</h1>
            <p class="lead mb-1">Tu número de pedido es <strong>{{ $pedido->codigo }}</strong></p>
            <x-estado-pedido :estado="$pedido->estado->slug" />
        </div>

        @if ($efectivoPendiente)
            <x-alerta tipo="info" titulo="Pagas al recibir">
                Tendrás que pagar L {{ number_format($pedido->total, 2) }} en efectivo
                {{ $esDomicilio ? 'cuando te entreguen' : 'cuando retires' }} tu pedido.
            </x-alerta>
        @endif

        <div class="row g-4 mt-1 align-items-start">
            <div class="col-md-7">
                {{-- h-auto anula el height:100% de .zf-tarjeta, que estiraba la tarjeta y encimaba la siguiente --}}
                <div class="card zf-tarjeta h-auto mb-3">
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

                <div class="card zf-tarjeta h-auto">
                    <div class="card-body">
                        <h2 class="h5">{{ $esDomicilio ? 'Entrega a domicilio' : 'Retiro en tienda' }}</h2>
                        <p class="mb-1">
                            <strong>{{ $entrega->fecha_entrega->locale('es')->translatedFormat('l d \d\e F \d\e Y') }}</strong><br>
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
                <div class="card zf-tarjeta h-auto">
                    <div class="card-body">
                        <h2 class="h5">Resumen y pago</h2>
                        <div class="d-flex justify-content-between"><span>Subtotal</span><span>L {{ number_format($pedido->subtotal, 2) }}</span></div>
                        @if ($pedido->descuento_cupon > 0)
                            <div class="d-flex justify-content-between text-success">
                                <span>Cupón {{ $pedido->cupon?->codigo }}</span><span>−L {{ number_format($pedido->descuento_cupon, 2) }}</span>
                            </div>
                        @endif
                        <div class="d-flex justify-content-between"><span>Envío</span><span>L {{ number_format($pedido->costo_envio, 2) }}</span></div>
                        <div class="d-flex justify-content-between"><span>ISV</span><span>L {{ number_format($pedido->isv, 2) }}</span></div>
                        <hr>
                        <div class="d-flex justify-content-between fs-5 mb-3"><strong>Total</strong><strong>L {{ number_format($pedido->total, 2) }}</strong></div>

                        @if ($pedido->estado->slug === 'listo_para_entregar')
                            @if ($pedido->fecha_limite_pago && ! $efectivoPendiente)
                                <p class="small text-muted">Paga antes del {{ $pedido->fecha_limite_pago->locale('es')->translatedFormat('d \d\e F, H:i') }}.</p>
                            @endif

                            @if ($efectivoPendiente)
                                <button type="button" class="btn zf-boton-secundario w-100" id="btnCambiarPago">Prefiero pagar ahora</button>
                            @endif

                            <div id="pagoAviso"></div>
                            <form id="formPagarPedido" data-url="{{ route('api.pedidos.pagar', $pedido) }}" novalidate
                                  class="{{ $efectivoPendiente ? 'd-none mt-3' : '' }}">
                                <p class="fw-semibold mb-2">¿Cómo quieres pagar?</p>
                                @foreach ($metodos as $m)
                                    <div class="form-check border rounded-3 p-2 ps-5 mb-2">
                                        <input class="form-check-input" type="radio" name="metodo_pago_id" id="metodo{{ $m->id }}"
                                               value="{{ $m->id }}" data-slug="{{ $m->slug }}" data-comprobante="{{ $m->requiere_comprobante ? 1 : 0 }}"
                                            @checked($loop->first && ! $efectivoPendiente)>
                                        <label class="form-check-label w-100" for="metodo{{ $m->id }}">
                                            {{ $m->nombre }}
                                            @if (isset($notasMetodo[$m->slug]))
                                                <span class="d-block small text-muted">{{ $notasMetodo[$m->slug] }}</span>
                                            @endif
                                        </label>
                                    </div>
                                @endforeach

                                <div id="pagoTarjeta" class="mt-2 d-none">
                                    <input name="tarjeta_numero" class="form-control form-control-sm mb-2" placeholder="4111 1111 1111 1111" maxlength="23">
                                    <div class="row g-2 mb-2">
                                        <div class="col"><input name="tarjeta_vence" class="form-control form-control-sm" placeholder="MM/AA" maxlength="5"></div>
                                        <div class="col"><input name="tarjeta_cvv" type="password" class="form-control form-control-sm" placeholder="CVV" maxlength="4"></div>
                                    </div>
                                </div>

                                <div id="pagoTransferencia" class="mt-2 d-none">
                                    <input name="comprobante" type="file" class="form-control form-control-sm mb-2" accept="image/jpeg,image/png,image/webp">
                                </div>

                                <button type="submit" class="btn zf-boton-principal w-100 mt-2" id="btnPagarPedido">Confirmar forma de pago</button>
                            </form>
                        @elseif (in_array($pedido->estado->slug, ['pendiente', 'en_armado'], true))
                            <button type="button" class="btn btn-secondary w-100" disabled style="cursor: not-allowed; opacity: .65;">
                                Pagar pedido
                            </button>
                            <p class="small text-muted mt-2">
                                El pago se habilitará automáticamente cuando el taller marque tu arreglo como <strong>Listo para entregar</strong>.
                            </p>

                            <p class="small fw-semibold mb-1">Podrás pagar con:</p>
                            <ul class="list-unstyled small mb-0">
                                @foreach ($metodos as $m)
                                    <li class="mb-1">
                                        <strong>{{ $m->nombre }}</strong>
                                        @if (isset($notasMetodo[$m->slug])) · <span class="text-muted">{{ $notasMetodo[$m->slug] }}</span> @endif
                                    </li>
                                @endforeach
                            </ul>
                        @elseif ($pago)
                            <hr>
                            <div class="small">
                                {{ $pago->metodoPago->nombre }}
                                @if ($pago->tarjeta_ultimos4) · {{ $pago->tarjeta_marca }} terminada en {{ $pago->tarjeta_ultimos4 }} @endif
                                <br>
                                <span class="text-muted">{{ $textoPago[$pago->estado] ?? $pago->estado }}@if ($pago->referencia) · Ref. {{ $pago->referencia }}@endif</span>
                            </div>
                            @if ($pedido->factura?->estado === 'emitida')
                                <a class="btn zf-boton-secundario w-100 mt-3" href="{{ route('facturas.mostrar', $pedido->factura) }}">Ver factura</a>
                            @endif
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

@push('scripts')
    <script>
        (() => {
            const form = document.getElementById('formPagarPedido');
            if (!form) return;

            const metodo = () => form.querySelector('[name="metodo_pago_id"]:checked');
            const actualizar = () => {
                const m = metodo();
                document.getElementById('pagoTarjeta').classList.toggle('d-none', m?.dataset.slug !== 'tarjeta');
                document.getElementById('pagoTransferencia').classList.toggle('d-none', m?.dataset.comprobante !== '1');
                document.getElementById('btnPagarPedido').textContent = m?.dataset.slug === 'efectivo' ? 'Pagaré en efectivo al recibir' : 'Pagar pedido';
            };
            form.querySelectorAll('[name="metodo_pago_id"]').forEach((r) => r.addEventListener('change', actualizar));
            actualizar();

            // Si ya había escogido efectivo, este botón muestra otra vez las formas de pago
            document.getElementById('btnCambiarPago')?.addEventListener('click', (e) => {
                form.classList.remove('d-none');
                e.currentTarget.classList.add('d-none');
            });

            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                const btn = document.getElementById('btnPagarPedido');
                const aviso = document.getElementById('pagoAviso');
                const textoOriginal = btn.textContent;
                btn.disabled = true;
                btn.textContent = 'Procesando…';
                aviso.replaceChildren();

                try {
                    const envio = new FormData(form);
                    await zafiroFetch.post(form.dataset.url, envio);
                    window.location.reload();
                } catch (err) {
                    btn.disabled = false;
                    btn.textContent = textoOriginal;
                    const msg = Object.values(err.datos?.errors ?? {})[0]?.[0] ?? err.datos?.message ?? 'No se pudo procesar el pago.';
                    const alerta = document.createElement('div');
                    alerta.className = 'alert alert-danger py-2 small';
                    alerta.textContent = msg;
                    aviso.replaceChildren(alerta);
                }
            });
        })();
    </script>
@endpush
