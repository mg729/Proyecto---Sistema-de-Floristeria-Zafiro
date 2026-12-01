@extends('layouts.admin')

@section('title', 'Empleados · Floristería Zafiro')
@section('titulo', 'Empleados')
@section('subtitulo', 'Cuentas del personal, su rol y su sucursal')

@push('styles')
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/empleados.css') }}" rel="stylesheet">
@endpush

@section('content')
        <div id="empleados" data-url-listar="{{ route('admin.empleados.listar') }}" data-url-base="{{ route('admin.empleados.listar') }}">

        <div class="emp-filtros mb-3">
            <div class="emp-filtro-buscar">
                <label class="form-label small text-muted" for="filtro-buscar">Buscar</label>
                <div class="emp-buscador">
                    <i class="bi bi-search"></i>
                    <input type="search" id="filtro-buscar" class="form-control" placeholder="Nombre, correo o identidad">
                </div>
            </div>
            <div>
                <label class="form-label small text-muted" for="filtro-rol">Rol</label>
                <select id="filtro-rol" class="form-select">
                    <option value="">Todos</option>
                    @foreach ($roles as $rol)
                        <option value="{{ $rol->id }}">{{ $rol->nombre }}</option>
                    @endforeach
                </select>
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
                    <option value="">Todos</option>
                    <option value="1">Activos</option>
                    <option value="0">Inactivos</option>
                </select>
            </div>
            <button type="button" class="emp-btn-limpiar" id="btn-limpiar" hidden>
                <i class="bi bi-x-circle"></i> Limpiar filtros
            </button>
            <button type="button" class="emp-btn" id="btn-nuevo">
                <i class="bi bi-person-plus"></i> Nuevo empleado
            </button>
        </div>

        <div id="alerta-empleados"></div>

        <x-tabla-admin id="tabla-empleados" :cabeceras="['Empleado', 'Identidad', 'Rol', 'Sucursal', 'Contratación', 'Estado', 'Acciones']">
            <tr>
                <td colspan="7" class="text-center text-muted py-4">Cargando empleados...</td>
            </tr>

            <x-slot:pie>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <small class="text-muted" id="resumen-paginas"></small>
                    <nav aria-label="Páginas de empleados">
                        <ul class="emp-paginacion" id="paginacion"></ul>
                    </nav>
                </div>
            </x-slot:pie>
        </x-tabla-admin>
    </div>
@endsection

@section('modales')
    <x-modal id="modalEmpleado" titulo="Nuevo empleado">
        <form id="form-empleado" novalidate>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="campo-nombre">Nombre</label>
                    <input type="text" class="form-control" id="campo-nombre" name="nombre" maxlength="80">
                    <div class="invalid-feedback" data-error="nombre"></div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="campo-apellido">Apellido</label>
                    <input type="text" class="form-control" id="campo-apellido" name="apellido" maxlength="80">
                    <div class="invalid-feedback" data-error="apellido"></div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="campo-email">Correo</label>
                    <input type="email" class="form-control" id="campo-email" name="email" maxlength="150">
                    <div class="invalid-feedback" data-error="email"></div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="campo-telefono">Teléfono</label>
                    <input type="tel" class="form-control" id="campo-telefono" name="telefono" maxlength="8" inputmode="numeric">
                    <div class="invalid-feedback" data-error="telefono"></div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="campo-identidad">Número de identidad</label>
                    <input type="text" class="form-control" id="campo-identidad" name="numero_identidad" maxlength="13" inputmode="numeric" placeholder="13 dígitos, sin guiones">
                    <div class="invalid-feedback" data-error="numero_identidad"></div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="campo-fecha">Fecha de contratación</label>
                    <input type="date" class="form-control" id="campo-fecha" name="fecha_contratacion" max="{{ now()->toDateString() }}">
                    <div class="invalid-feedback" data-error="fecha_contratacion"></div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="campo-rol">Rol</label>
                    <select class="form-select" id="campo-rol" name="rol_id">
                        <option value="">Elige un rol</option>
                        @foreach ($roles as $rol)
                            <option value="{{ $rol->id }}" data-slug="{{ $rol->slug }}">{{ $rol->nombre }}</option>
                        @endforeach
                    </select>
                    <div class="invalid-feedback" data-error="rol_id"></div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="campo-tienda" id="etiqueta-tienda">Sucursal</label>
                    <select class="form-select" id="campo-tienda" name="tienda_id">
                        <option value="">Sin sucursal (administrador general)</option>
                        @foreach ($tiendas as $tienda)
                            <option value="{{ $tienda->id }}">{{ $tienda->nombre }}</option>
                        @endforeach
                    </select>
                    <div class="invalid-feedback" data-error="tienda_id"></div>
                </div>
                <div class="col-12">
                    <label class="form-label" for="campo-password" id="etiqueta-password">Contraseña temporal</label>
                    <input type="password" class="form-control" id="campo-password" name="password" autocomplete="new-password">
                    <div class="form-text" id="ayuda-password">Mínimo 8 caracteres, con letras y números. El empleado la usará para su primer ingreso.</div>
                    <div class="invalid-feedback" data-error="password"></div>
                </div>
            </div>
        </form>

        <x-slot:pie>
            <button type="button" class="emp-btn-secundario" data-bs-dismiss="modal">Cancelar</button>
            <button type="submit" form="form-empleado" class="emp-btn" id="btn-guardar">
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
    <script src="{{ asset('js/empleados.js') }}" defer></script>
@endpush