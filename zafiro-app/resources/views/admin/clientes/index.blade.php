@extends('layouts.admin')

@section('title', 'Clientes · Floristería Zafiro')
@section('titulo', 'Clientes')
@section('subtitulo', 'Cuentas de los clientes, sus compras y su acceso')

@push('styles')
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/empleados.css') }}" rel="stylesheet">
    <link href="{{ asset('css/clientes.css') }}" rel="stylesheet">
@endpush

@section('content')
    <div id="clientes" data-url="{{ route('admin.clientes.index') }}">

        <div class="emp-filtros mb-3">
            <div class="emp-filtro-buscar">
                <label class="form-label small text-muted" for="filtro-buscar">Buscar</label>
                <div class="emp-buscador">
                    <i class="bi bi-search"></i>
                    <input type="search" id="filtro-buscar" class="form-control" maxlength="60" placeholder="Nombre, correo, teléfono o RTN">
                </div>
            </div>
            <div>
                <label class="form-label small text-muted" for="filtro-estado">Estado</label>
                <select id="filtro-estado" class="form-select">
                    <option value="">Todos</option>
                    <option value="1">Activos</option>
                    <option value="0">Inactivos</option>
                </select>
            </div>
            <div>
                <label class="form-label small text-muted" for="filtro-orden">Ordenar por</label>
                <select id="filtro-orden" class="form-select">
                    <option value="recientes">Más recientes</option>
                    <option value="frecuentes">Más pedidos</option>
                </select>
            </div>
            <button type="button" class="emp-btn-limpiar" id="btn-limpiar" hidden>
                <i class="bi bi-x-circle"></i> Limpiar filtros
            </button>
        </div>

        <div id="alerta-clientes"></div>

        <x-tabla-admin id="tabla-clientes" :cabeceras="['Cliente', 'Contacto', 'Facturación', 'Compras', 'Estado', 'Acciones']">
            <tr>
                <td colspan="6" class="text-center text-muted py-4">Cargando clientes...</td>
            </tr>

            <x-slot:pie>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <small class="text-muted" id="resumen"></small>
                    <nav aria-label="Páginas de clientes">
                        <ul class="emp-paginacion" id="paginacion"></ul>
                    </nav>
                </div>
            </x-slot:pie>
        </x-tabla-admin>
    </div>
@endsection

@section('modales')
    <x-modal id="modalEstado" titulo="Cambiar acceso" tamano="">
        <p class="mb-0" id="texto-estado"></p>

        <x-slot:pie>
            <button type="button" class="emp-btn-secundario" data-bs-dismiss="modal">Cancelar</button>
            <button type="button" class="emp-btn" id="btn-confirmar-estado">Confirmar</button>
        </x-slot:pie>
    </x-modal>
@endsection

@push('scripts')
    <script src="{{ asset('js/clientes.js') }}" defer></script>
@endpush
