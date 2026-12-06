@extends('layouts.admin')

@section('title', 'Pedidos por cobrar · Floristería Zafiro')
@section('titulo', 'Pedidos por cobrar')
@section('subtitulo', 'Pedidos pendientes, en armado o listos para entregar (efectivo)')

@push('styles')
    <link href="{{ asset('css/empleados.css') }}" rel="stylesheet">
@endpush

@section('content')
    <div id="pedidos-admin"
         data-url-listar="{{ route('api.admin.pedidos.index') }}"
         data-url-cancelar-base="{{ url('/api/admin/pedidos') }}">

        <div class="emp-filtros mb-3">
            <div class="emp-filtro-buscar">
                <label class="form-label small text-muted" for="filtro-buscar">Buscar</label>
                <div class="emp-buscador">
                    <i class="bi bi-search"></i>
                    <input type="search" id="filtro-buscar" class="form-control" placeholder="Código o cliente">
                </div>
            </div>
            <div>
                <label class="form-label small text-muted" for="filtro-estado">Estado</label>
                <select id="filtro-estado" class="form-select">
                    <option value="">Todos</option>
                    <option value="pendiente">Pendiente</option>
                    <option value="en_armado">En armado</option>
                    <option value="listo_para_entregar">Listo para entregar</option>
                    <option value="cancelado">Cancelado</option>
                </select>
            </div>
            <button type="button" class="emp-btn-limpiar" id="btn-limpiar" hidden>
                <i class="bi bi-x-circle"></i> Limpiar filtros
            </button>
        </div>

        <div id="alerta-pedidos"></div>

        <x-tabla-admin id="tabla-pedidos" :cabeceras="['Pedido', 'Cliente', 'Entrega / tienda', 'Total', 'Estado', 'Acciones']">
            <tr><td colspan="6" class="text-center text-muted py-4">Cargando pedidos...</td></tr>
        </x-tabla-admin>
    </div>
@endsection

@section('modales')
    <x-modal id="modalCancelar" titulo="Cancelar pedido" tamano="">
        <p class="mb-2" id="texto-cancelar"></p>
        <label class="form-label" for="motivo-cancelacion">Motivo</label>
        <textarea class="form-control" id="motivo-cancelacion" rows="3" maxlength="255" placeholder="Escribe el motivo de la cancelación"></textarea>
        <div class="invalid-feedback d-block" id="error-motivo"></div>
        <x-slot:pie>
            <button type="button" class="emp-btn-secundario" data-bs-dismiss="modal">Volver</button>
            <button type="button" class="emp-btn" id="btn-confirmar-cancelar">Cancelar pedido</button>
        </x-slot:pie>
    </x-modal>
@endsection

@push('scripts')
    <script src="{{ asset('js/pedidos-admin.js') }}" defer></script>
@endpush
