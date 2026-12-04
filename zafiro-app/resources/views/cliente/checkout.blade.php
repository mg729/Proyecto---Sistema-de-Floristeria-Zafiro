@extends('layouts.publico')

@section('title', 'Finalizar compra · Floristería Zafiro')

@section('content')
    @php
        $zonasConEnvio = $tarifas->pluck('zona_id')->all();
    @endphp

    <div class="container py-5"
         id="checkoutPagina"
         data-carrito-url="{{ route('api.carrito.index') }}"
         data-agenda-url="{{ route('api.agenda.cupos') }}"
         data-checkout-url="{{ route('api.checkout.store') }}"
         data-carrito-pagina="{{ route('carrito') }}"
         data-tienda-id="{{ $tienda->id }}">

        <h1 class="h2 mb-3">Finalizar compra</h1>

        {{-- Indicador de pasos --}}
        <ol class="list-unstyled d-flex gap-2 mb-4" id="indicadorPasos">
            <li class="badge rounded-pill text-bg-success" data-indicador="1">1 · Entrega</li>
            <li class="badge rounded-pill text-bg-light border" data-indicador="2">2 · Facturación</li>
            <li class="badge rounded-pill text-bg-light border" data-indicador="3">3 · Pago</li>
        </ol>

        <div id="checkoutAviso"></div>

        <div class="row g-4">
            <div class="col-lg-8">
                <form id="formCheckout" novalidate>

                    {{-- ───────── Paso 1: entrega ───────── --}}
                    <section data-paso="1" class="card zf-tarjeta mb-3">
                        <div class="card-body">
                            <h2 class="h5 mb-3">¿Cómo y cuándo lo recibes?</h2>

                            <div class="btn-group w-100 mb-3" role="group" aria-label="Tipo de entrega">
                                <input type="radio" class="btn-check" name="tipo" id="tipoDomicilio" value="domicilio" checked>
                                <label class="btn btn-outline-success" for="tipoDomicilio">Envío a domicilio</label>
                                <input type="radio" class="btn-check" name="tipo" id="tipoRetiro" value="retiro_tienda">
                                <label class="btn btn-outline-success" for="tipoRetiro">Retiro en tienda</label>
                            </div>

                            <div id="bloqueDomicilio">
                                @if ($direcciones->isNotEmpty())
                                    <div class="mb-3">
                                        <label class="form-label" for="libreta">Mis direcciones</label>
                                        <select id="libreta" class="form-select">
                                            <option value="">Escribir otra dirección</option>
                                            @foreach ($direcciones as $dir)
                                                @php $sinEnvio = ! in_array($dir->zona_id, $zonasConEnvio, true); @endphp
                                                <option value="{{ $dir->id }}" @disabled($sinEnvio)>
                                                    {{ $dir->alias }} · {{ $dir->zona->nombre ?? '' }}{{ $sinEnvio ? ' (sin envío desde esta tienda)' : '' }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                @endif

                                <div class="mb-3">
                                    <label class="form-label" for="zona_id">Zona</label>
                                    <select id="zona_id" name="zona_id" class="form-select">
                                        <option value="">Escoge la zona…</option>
                                        @foreach ($tarifas as $t)
                                            <option value="{{ $t->zona_id }}">
                                                {{ $t->zona->nombre }} · L {{ number_format($t->costo, 2) }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <div class="invalid-feedback"></div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label" for="direccion_entrega">Dirección exacta</label>
                                    <textarea id="direccion_entrega" name="direccion_entrega" class="form-control" rows="2" maxlength="255"></textarea>
                                    <div class="invalid-feedback"></div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label" for="referencias">Referencias</label>
                                    <input id="referencias" name="referencias" class="form-control" maxlength="255" placeholder="Portón negro, frente a la pulpería…">
                                    <div class="invalid-feedback"></div>
                                </div>

                                <div class="form-check mb-3" id="bloqueGuardar">
                                    <input class="form-check-input" type="checkbox" id="guardar_direccion" name="guardar_direccion" value="1">
                                    <label class="form-check-label" for="guardar_direccion">Guardar esta dirección en mi libreta</label>
                                    <input class="form-control form-control-sm mt-2 d-none" name="alias_direccion" id="alias_direccion" maxlength="50" placeholder="Nombre para esta dirección (Casa, Oficina…)">
                                </div>
                            </div>

                            <div id="bloqueRetiro" class="alert alert-light border d-none">
                                <strong>{{ $tienda->nombre }}</strong><br>
                                {{ $tienda->direccion }}<br>
                                <span class="small text-muted">Tel. {{ $tienda->telefono }}</span>
                            </div>

                            <div class="row">
                                <div class="col-md-7 mb-3">
                                    <label class="form-label" for="nombre_destinatario" id="etiquetaDestinatario">Nombre de quien recibe</label>
                                    <input id="nombre_destinatario" name="nombre_destinatario" class="form-control" maxlength="120" value="{{ trim($usuario->nombre . ' ' . $usuario->apellido) }}">
                                    <div class="invalid-feedback"></div>
                                </div>
                                <div class="col-md-5 mb-3">
                                    <label class="form-label" for="telefono_destinatario">Teléfono</label>
                                    <input id="telefono_destinatario" name="telefono_destinatario" class="form-control" maxlength="20" inputmode="tel" value="{{ $usuario->telefono }}">
                                    <div class="invalid-feedback"></div>
                                </div>
                            </div>

                            <div class="form-check mb-3" id="bloqueSorpresa">
                                <input class="form-check-input" type="checkbox" id="es_sorpresa" name="es_sorpresa" value="1">
                                <label class="form-check-label" for="es_sorpresa">Es una sorpresa (no avisar a quien recibe)</label>
                            </div>

                            <div class="mb-4">
                                <label class="form-label" for="notas_cliente">Notas para la floristería (opcional)</label>
                                <textarea id="notas_cliente" name="notas_cliente" class="form-control" rows="2" maxlength="500"></textarea>
                                <div class="invalid-feedback"></div>
                            </div>

                            {{-- Programador de envíos (4.2) --}}
                            <h3 class="h6">Fecha y turno de entrega</h3>
                            <div class="border rounded-3 p-3">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <button type="button" class="btn btn-sm btn-outline-secondary" id="mesAnterior" aria-label="Mes anterior">‹</button>
                                    <strong id="tituloMes" class="text-capitalize"></strong>
                                    <button type="button" class="btn btn-sm btn-outline-secondary" id="mesSiguiente" aria-label="Mes siguiente">›</button>
                                </div>
                                <div class="row row-cols-7 g-1 text-center small text-muted mb-1">
                                    @foreach (['L', 'M', 'M', 'J', 'V', 'S', 'D'] as $d)
                                        <div class="col">{{ $d }}</div>
                                    @endforeach
                                </div>
                                <div class="row row-cols-7 g-1" id="calendarioDias"></div>

                                <div id="listaTurnos" class="mt-3"></div>
                            </div>
                            <input type="hidden" name="fecha_entrega" id="fecha_entrega">
                            <input type="hidden" name="turno_entrega_id" id="turno_entrega_id">
                            <div class="text-danger small mt-1" id="errorAgenda"></div>
                        </div>
                    </section>

                    {{-- ───────── Paso 2: facturación ───────── --}}
                    <section data-paso="2" class="card zf-tarjeta mb-3 d-none">
                        <div class="card-body">
                            <h2 class="h5 mb-3">Datos de facturación</h2>
                            <p class="text-muted small">Si los dejas en blanco, la factura sale a nombre de consumidor final.</p>

                            <div class="mb-3">
                                <label class="form-label" for="nombre_facturacion">Nombre o razón social</label>
                                <input id="nombre_facturacion" name="nombre_facturacion" class="form-control" maxlength="150" value="{{ $cliente->nombre_facturacion }}">
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="rtn">RTN (14 dígitos)</label>
                                <input id="rtn" name="rtn" class="form-control" maxlength="14" inputmode="numeric" value="{{ $cliente->rtn }}">
                                <div class="invalid-feedback"></div>
                            </div>
                        </div>
                    </section>

                    {{-- ───────── Paso 3: pago ───────── --}}
                    <section data-paso="3" class="card zf-tarjeta mb-3 d-none">
                        <div class="card-body">
                            <h2 class="h5 mb-3">¿Cómo pagas?</h2>

                            @foreach ($metodos as $m)
                                <div class="form-check border rounded-3 p-3 ps-5 mb-2">
                                    <input class="form-check-input" type="radio" name="metodo_pago_id" id="metodo{{ $m->id }}"
                                           value="{{ $m->id }}" data-slug="{{ $m->slug }}" data-comprobante="{{ $m->requiere_comprobante ? 1 : 0 }}"
                                        @checked($loop->first)>
                                    <label class="form-check-label w-100" for="metodo{{ $m->id }}">{{ $m->nombre }}</label>
                                </div>
                            @endforeach
                            <div class="text-danger small" data-error="metodo_pago_id"></div>

                            <div id="pagoTarjeta" class="mt-3 d-none">
                                <div class="mb-3">
                                    <label class="form-label" for="tarjeta_numero">Número de tarjeta</label>
                                    <input id="tarjeta_numero" name="tarjeta_numero" class="form-control" inputmode="numeric" autocomplete="cc-number" maxlength="23" placeholder="4111 1111 1111 1111">
                                    <div class="invalid-feedback"></div>
                                </div>
                                <div class="row">
                                    <div class="col mb-3">
                                        <label class="form-label" for="tarjeta_vence">Vence (MM/AA)</label>
                                        <input id="tarjeta_vence" name="tarjeta_vence" class="form-control" autocomplete="cc-exp" maxlength="5" placeholder="08/29">
                                        <div class="invalid-feedback"></div>
                                    </div>
                                    <div class="col mb-3">
                                        <label class="form-label" for="tarjeta_cvv">CVV</label>
                                        <input id="tarjeta_cvv" name="tarjeta_cvv" type="password" class="form-control" inputmode="numeric" autocomplete="cc-csc" maxlength="4">
                                        <div class="invalid-feedback"></div>
                                    </div>
                                </div>
                                <div class="small text-muted">Pago de demostración: no se cobra nada y solo se guarda la marca y los últimos 4 dígitos.</div>
                            </div>

                            <div id="pagoTransferencia" class="mt-3 d-none">
                                <div class="alert alert-light border small">
                                    Haz la transferencia por el total del pedido y sube aquí la foto o captura del comprobante.
                                    Tienes 24 horas para confirmarla.
                                </div>
                                <label class="form-label" for="comprobante">Comprobante (JPG o PNG, máx. 4 MB)</label>
                                <input id="comprobante" name="comprobante" type="file" class="form-control" accept="image/jpeg,image/png">
                                <div class="invalid-feedback"></div>
                            </div>

                            <div id="pagoEfectivo" class="mt-3 d-none">
                                <div class="alert alert-light border small mb-0">
                                    Pagas en efectivo cuando recibes o retiras tu pedido.
                                </div>
                            </div>
                        </div>
                    </section>

                    <div class="d-flex justify-content-between">
                        <button type="button" class="btn zf-boton-secundario" id="botonAtras">Atrás</button>
                        <button type="button" class="btn zf-boton-principal" id="botonSiguiente">Siguiente</button>
                        <button type="submit" class="btn zf-boton-principal d-none" id="botonConfirmar">Confirmar pedido</button>
                    </div>
                </form>
            </div>

            {{-- Resumen que se recalcula con la zona --}}
            <div class="col-lg-4">
                <div class="card zf-tarjeta position-sticky" style="top: 90px" id="resumenCheckout">
                    <div class="card-body"><p class="text-muted mb-0">Cargando resumen…</p></div>
                </div>
            </div>
        </div>
    </div>

    <script type="application/json" id="datosCheckout">@json([
        'direcciones' => $direcciones->mapWithKeys(fn ($d) => [$d->id => [
            'zona_id' => $d->zona_id,
            'nombre_contacto' => $d->nombre_contacto,
            'telefono_contacto' => $d->telefono_contacto,
            'direccion_exacta' => $d->direccion_exacta,
            'referencias' => $d->referencias,
        ]]),
    ], JSON_HEX_TAG)</script>
@endsection

@push('scripts')
    <script src="{{ asset('js/checkout.js') }}" defer></script>
@endpush
