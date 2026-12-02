@extends('layouts.admin')

@section('title', 'Facturas · Floristería Zafiro')
@section('titulo', 'Facturas')
@section('subtitulo', 'Historial de facturas emitidas y anuladas')

@push('styles')
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/empleados.css') }}" rel="stylesheet">
@endpush

@section('content')
    <div id="facturas" data-url="{{ route('admin.facturas.listar') }}" data-url-ver="{{ url('facturas') }}">

        <div class="emp-filtros mb-3">
            <div class="emp-filtro-buscar">
                <label class="form-label small text-muted" for="filtro-buscar">Buscar</label>
                <div class="emp-buscador">
                    <i class="bi bi-search"></i>
                    <input type="search" id="filtro-buscar" class="form-control" placeholder="Número, cliente o RTN">
                </div>
            </div>
            <div>
                <label class="form-label small text-muted" for="filtro-desde">Desde</label>
                <input type="date" id="filtro-desde" class="form-control">
            </div>
            <div>
                <label class="form-label small text-muted" for="filtro-hasta">Hasta</label>
                <input type="date" id="filtro-hasta" class="form-control">
            </div>
            <div>
                <label class="form-label small text-muted" for="filtro-tienda">Sucursal</label>
                <select id="filtro-tienda" class="form-select">
                    <option value="">Todas</option>
                    @foreach ($tiendas as $tienda)
                        <option value="{{ $tienda->id }}">{{ $tienda->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label small text-muted" for="filtro-estado">Estado</label>
                <select id="filtro-estado" class="form-select">
                    <option value="">Todas</option>
                    <option value="emitida">Emitidas</option>
                    <option value="anulada">Anuladas</option>
                </select>
            </div>
            <button type="button" class="emp-btn-limpiar" id="btn-limpiar" hidden>
                <i class="bi bi-x-circle"></i> Limpiar filtros
            </button>
        </div>

        <div id="alerta-facturas"></div>

        <x-tabla-admin id="tabla-facturas" :cabeceras="['Factura', 'Fecha', 'Cliente', 'Sucursal', 'Total', 'Estado', 'Acciones']">
            <tr>
                <td colspan="7" class="text-center text-muted py-4">Cargando facturas...</td>
            </tr>

            <x-slot:pie>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <small class="text-muted" id="resumen"></small>
                    <nav aria-label="Páginas de facturas">
                        <ul class="emp-paginacion" id="paginacion"></ul>
                    </nav>
                </div>
            </x-slot:pie>
        </x-tabla-admin>
    </div>
@endsection

@section('modales')
    <x-modal id="modalAnular" titulo="Anular factura" tamano="">
        <form id="form-anular" novalidate>
            <p id="texto-anular"></p>
            <label class="form-label" for="campo-motivo">Motivo</label>
            <textarea class="form-control" id="campo-motivo" name="motivo" rows="3" maxlength="255" placeholder="Por ejemplo: error en el nombre del cliente"></textarea>
            <div class="invalid-feedback" data-error="motivo"></div>
            <div class="form-text">El número no se vuelve a usar. La factura queda en el historial como anulada.</div>
        </form>

        <x-slot:pie>
            <button type="button" class="emp-btn-secundario" data-bs-dismiss="modal">Cancelar</button>
            <button type="submit" form="form-anular" class="emp-btn" id="btn-anular">
                <span class="spinner-border spinner-border-sm d-none" aria-hidden="true"></span>
                Anular factura
            </button>
        </x-slot:pie>
    </x-modal>
@endsection

@push('scripts')
    <script src="{{ asset('js/facturas.js') }}" defer></script>
@endpush