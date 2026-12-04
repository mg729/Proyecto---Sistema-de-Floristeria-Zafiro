@extends('layouts.publico')

@section('title', 'Mi carrito · Floristería Zafiro')

@section('content')
    <div class="container py-5">
        <h1 class="h2 mb-4">Mi carrito</h1>

        @if (session('aviso'))
            <x-alerta tipo="info">{{ session('aviso') }}</x-alerta>
        @endif

        <div id="carritoAvisoPagina"></div>

        <div id="carritoPagina"
             data-carrito-url="{{ route('api.carrito.index') }}"
             data-checkout-url="{{ route('checkout') }}"
             data-catalogo-url="{{ route('catalogo') }}"
             data-login-url="{{ route('login') }}">
            <div class="row g-4">
                <div class="col-lg-8" id="carritoLineas">
                    <p class="text-muted">Cargando tu carrito…</p>
                </div>
                <div class="col-lg-4" id="carritoResumen"></div>
            </div>
        </div>
    </div>

    <script type="application/json" id="plantillasTarjeta">@json($plantillas, JSON_HEX_TAG)</script>
@endsection

@pushOnce('scripts', 'carrito-js')
    <script src="{{ asset('js/carrito.js') }}" defer></script>
@endPushOnce
