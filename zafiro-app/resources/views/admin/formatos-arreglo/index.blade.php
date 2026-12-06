@extends('layouts.admin')

@section('title', 'Formatos · Floristería Zafiro')
@section('titulo', 'Formatos de arreglo')
@section('subtitulo', 'Tipos de presentación para los arreglos')

@push('styles')
    <link href="{{ asset('css/empleados.css') }}" rel="stylesheet">
@endpush

@section('content')
    <div id="formatos" data-url-listar="{{ route('api.admin.formatos-arreglo.index') }}" data-url-base="{{ route('api.admin.formatos-arreglo.index') }}">
        <div class="emp-filtros mb-3">
            <div class="emp-filtro-buscar">
                <label class="form-label small text-muted" for="filtro-buscar">Buscar</label>
                <div class="emp-buscador">
                    <i class="bi bi-search"></i>
                    <input type="search" id="filtro-buscar" class="form-control" placeholder="Nombre o descripción">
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
            <button type="button" class="emp-btn-limpiar" id="btn-limpiar" hidden>
                <i class="bi bi-x-circle"></i> Limpiar filtros
            </button>
            <button type="button" class="emp-btn" id="btn-nuevo">
                <i class="bi bi-plus-lg"></i> Nuevo formato
            </button>
        </div>

        <div id="alerta-formatos"></div>

        <x-tabla-admin id="tabla-formatos" :cabeceras="['Formato', 'Descripción', 'Estado', 'Acciones']">
            <tr><td colspan="4" class="text-center text-muted py-4">Cargando formatos...</td></tr>
            <x-slot:pie>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <small class="text-muted" id="resumen-paginas"></small>
                    <nav aria-label="Páginas de formatos"><ul class="emp-paginacion" id="paginacion"></ul></nav>
                </div>
            </x-slot:pie>
        </x-tabla-admin>
    </div>
@endsection

@section('modales')
    <x-modal id="modalFormato" titulo="Nuevo formato">
        <form id="form-formato" novalidate>
            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label" for="campo-nombre">Nombre</label>
                    <input type="text" class="form-control" id="campo-nombre" name="nombre" maxlength="80">
                    <div class="invalid-feedback" data-error="nombre"></div>
                </div>
                <div class="col-12">
                    <label class="form-label" for="campo-descripcion">Descripción</label>
                    <textarea class="form-control" id="campo-descripcion" name="descripcion" rows="3" maxlength="255"></textarea>
                    <div class="invalid-feedback" data-error="descripcion"></div>
                </div>
            </div>
        </form>
        <x-slot:pie>
            <button type="button" class="emp-btn-secundario" data-bs-dismiss="modal">Cancelar</button>
            <button type="submit" form="form-formato" class="emp-btn" id="btn-guardar">
                <span class="spinner-border spinner-border-sm d-none" aria-hidden="true"></span>
                <span>Guardar</span>
            </button>
        </x-slot:pie>
    </x-modal>

    <x-modal id="modalEstado" titulo="Cambiar estado" tamano="">
        <p class="mb-0" id="texto-estado"></p>
        <x-slot:pie>
            <button type="button" class="emp-btn-secundario" data-bs-dismiss="modal">Cancelar</button>
            <button type="button" class="emp-btn" id="btn-confirmar-estado">Confirmar</button>
        </x-slot:pie>
    </x-modal>
@endsection

@push('scripts')
    <script src="{{ asset('js/formatos-arreglo.js') }}" defer></script>
@endpush
