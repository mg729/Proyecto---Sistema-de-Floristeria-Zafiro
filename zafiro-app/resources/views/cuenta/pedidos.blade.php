@extends('layouts.publico')

@section('title', 'Mis pedidos · Floristería Zafiro')

@push('styles')
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,600;0,700;1,600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/perfil.css') }}" rel="stylesheet">
    <link href="{{ asset('css/pedidos-cliente.css') }}" rel="stylesheet">
@endpush

@section('content')
    <div class="prf container py-4 py-lg-5" id="mis-pedidos" data-url="{{ route('cuenta.pedidos.index') }}">

        <section class="prf-portada mb-4">
            <div class="prf-avatar" aria-hidden="true"><i class="bi bi-bag-heart"></i></div>
            <div class="prf-portada-texto flex-grow-1">
                <p class="prf-saludo">Hola, {{ auth()->user()->nombre }}</p>
                <h1 class="prf-nombre">Mis pedidos</h1>
                <p class="prf-correo mb-0">Sigue cada pedido paso a paso, del taller hasta la puerta.</p>
            </div>
            <a class="prf-btn-secundario text-decoration-none pdc-enlace-perfil" href="{{ route('cuenta.perfil') }}">
                <i class="bi bi-person-heart"></i> Mi perfil
            </a>
        </section>

        <section class="prf-tarjeta">
            <div class="pdc-barra">
                <div class="pdc-buscador">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <input type="search" class="form-control" id="buscar-pedidos" maxlength="60" placeholder="Busca por código, arreglo o quién recibe" aria-label="Buscar pedidos">
                </div>
                <select class="form-select pdc-periodo" id="periodo-pedidos" aria-label="Periodo">
                    <option value="">Cualquier fecha</option>
                    <option value="30">Últimos 30 días</option>
                    <option value="90">Últimos 3 meses</option>
                    <option value="365">Último año</option>
                </select>
            </div>

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div class="pdc-filtros" id="filtros-pedidos" role="group" aria-label="Filtrar por estado">
                    <button type="button" data-estado="" aria-pressed="true">Todos <span data-conteo="todos">0</span></button>
                    <button type="button" data-estado="en_curso" aria-pressed="false">En curso <span data-conteo="en_curso">0</span></button>
                    <button type="button" data-estado="entregado" aria-pressed="false">Entregados <span data-conteo="entregado">0</span></button>
                    <button type="button" data-estado="cancelado" aria-pressed="false">Cancelados <span data-conteo="cancelado">0</span></button>
                </div>
                <button type="button" class="prf-btn-secundario" id="btn-limpiar-pedidos" hidden>
                    <i class="bi bi-x-circle"></i> Limpiar búsqueda
                </button>
            </div>

            <div class="pdc-lista" id="lista-pedidos" aria-live="polite">
                <p class="text-muted mb-0">Cargando pedidos...</p>
            </div>

            <div class="text-center mt-4">
                <button type="button" class="prf-btn-secundario" id="btn-mas-pedidos" hidden>
                    <i class="bi bi-chevron-down"></i> Ver más pedidos
                </button>
            </div>
        </section>
    </div>

    <x-modal id="modalPedido" titulo="Detalle del pedido">
        <div id="detalle-pedido"></div>

        <x-slot:pie>
            <a class="prf-btn text-decoration-none d-none" id="btn-pagar" href="#">
                <i class="bi bi-credit-card"></i> Pagar pedido
            </a>
            <a class="prf-btn-secundario text-decoration-none d-none" id="btn-factura" href="#" target="_blank" rel="noopener">
                <i class="bi bi-receipt"></i> Ver factura
            </a>
            <button type="button" class="prf-btn" data-bs-dismiss="modal">Cerrar</button>
        </x-slot:pie>
    </x-modal>
@endsection

@push('scripts')
    <script src="{{ asset('js/pedidos-cliente.js') }}" defer></script>
@endpush