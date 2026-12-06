@extends('layouts.admin')

@section('title', 'Proveedores · Floristería Zafiro')
@section('titulo', 'Proveedores')
@section('subtitulo', 'Proveedores de insumos y compras')

@push('styles')
    <link href="{{ asset('css/empleados.css') }}" rel="stylesheet">
@endpush

@section('content')
    <div id="proveedores" data-url-listar="{{ route('api.admin.proveedores.index') }}" data-url-base="{{ route('api.admin.proveedores.index') }}">

        <div class="emp-filtros mb-3">
            <div class="emp-filtro-buscar">
                <label class="form-label small text-muted" for="filtro-buscar">Buscar</label>
                <div class="emp-buscador">
                    <i class="bi bi-search"></i>
                    <input type="search" id="filtro-buscar" class="form-control" placeholder="Nombre, RTN, contacto o correo">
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
                <i class="bi bi-plus-lg"></i> Nuevo proveedor
            </button>
        </div>

        <div id="alerta-proveedores"></div>

        <x-tabla-admin id="tabla-proveedores" :cabeceras="['Proveedor', 'Contacto', 'Teléfono / Correo', 'Dirección', 'Estado', 'Acciones']">
            <tr>
                <td colspan="6" class="text-center text-muted py-4">Cargando proveedores...</td>
            </tr>

            <x-slot:pie>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <small class="text-muted" id="resumen-paginas"></small>
                    <nav aria-label="Páginas de proveedores">
                        <ul class="emp-paginacion" id="paginacion"></ul>
                    </nav>
                </div>
            </x-slot:pie>
        </x-tabla-admin>
    </div>
@endsection

@section('modales')
    <x-modal id="modalProveedor" titulo="Nuevo proveedor">
        <form id="form-proveedor" novalidate>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="campo-nombre">Nombre</label>
                    <input type="text" class="form-control" id="campo-nombre" name="nombre" maxlength="150">
                    <div class="invalid-feedback" data-error="nombre"></div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="campo-rtn">RTN</label>
                    <input type="text" class="form-control" id="campo-rtn" name="rtn" maxlength="14" inputmode="numeric" placeholder="14 dígitos, sin guiones">
                    <div class="invalid-feedback" data-error="rtn"></div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="campo-contacto">Contacto</label>
                    <input type="text" class="form-control" id="campo-contacto" name="contacto" maxlength="100">
                    <div class="invalid-feedback" data-error="contacto"></div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="campo-telefono">Teléfono</label>
                    <input type="tel" class="form-control" id="campo-telefono" name="telefono" maxlength="8" inputmode="numeric">
                    <div class="invalid-feedback" data-error="telefono"></div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="campo-correo">Correo</label>
                    <input type="email" class="form-control" id="campo-correo" name="correo" maxlength="150">
                    <div class="invalid-feedback" data-error="correo"></div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="campo-direccion">Dirección</label>
                    <input type="text" class="form-control" id="campo-direccion" name="direccion" maxlength="255">
                    <div class="invalid-feedback" data-error="direccion"></div>
                </div>
            </div>
        </form>

        <x-slot:pie>
            <button type="button" class="emp-btn-secundario" data-bs-dismiss="modal">Cancelar</button>
            <button type="submit" form="form-proveedor" class="emp-btn" id="btn-guardar">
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
    <script src="{{ asset('js/proveedores.js') }}" defer></script>
@endpush
