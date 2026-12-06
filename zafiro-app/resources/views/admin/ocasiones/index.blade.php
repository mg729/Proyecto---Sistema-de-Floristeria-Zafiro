@extends('layouts.admin')

@section('title', 'Ocasiones · Floristería Zafiro')
@section('titulo', 'Ocasiones')
@section('subtitulo', 'Ocasiones y temporadas para organizar el catálogo')

@push('styles')
    <link href="{{ asset('css/empleados.css') }}" rel="stylesheet">
@endpush

@section('content')
    <div id="ocasiones" data-url-listar="{{ route('api.admin.ocasiones.index') }}" data-url-base="{{ route('api.admin.ocasiones.index') }}">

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
                    <option value="">Todas</option>
                    <option value="1">Activas</option>
                    <option value="0">Inactivas</option>
                </select>
            </div>
            <button type="button" class="emp-btn-limpiar" id="btn-limpiar" hidden>
                <i class="bi bi-x-circle"></i> Limpiar filtros
            </button>
            <button type="button" class="emp-btn" id="btn-nuevo">
                <i class="bi bi-plus-lg"></i> Nueva ocasión
            </button>
        </div>

        <div id="alerta-ocasiones"></div>

        <x-tabla-admin id="tabla-ocasiones" :cabeceras="['Ocasión', 'Temporada', 'Color', 'Orden', 'Estado', 'Acciones']">
            <tr>
                <td colspan="6" class="text-center text-muted py-4">Cargando ocasiones...</td>
            </tr>

            <x-slot:pie>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <small class="text-muted" id="resumen-paginas"></small>
                    <nav aria-label="Páginas de ocasiones">
                        <ul class="emp-paginacion" id="paginacion"></ul>
                    </nav>
                </div>
            </x-slot:pie>
        </x-tabla-admin>
    </div>
@endsection

@section('modales')
    <x-modal id="modalOcasion" titulo="Nueva ocasión">
        <form id="form-ocasion" novalidate>
            <div class="row g-3">
                <div class="col-md-8">
                    <label class="form-label" for="campo-nombre">Nombre</label>
                    <input type="text" class="form-control" id="campo-nombre" name="nombre" maxlength="80">
                    <div class="invalid-feedback" data-error="nombre"></div>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="campo-orden">Orden</label>
                    <input type="number" class="form-control" id="campo-orden" name="orden" min="0" max="65535" value="0">
                    <div class="invalid-feedback" data-error="orden"></div>
                </div>
                <div class="col-12">
                    <label class="form-label" for="campo-descripcion">Descripción</label>
                    <textarea class="form-control" id="campo-descripcion" name="descripcion" rows="2" maxlength="1000"></textarea>
                    <div class="invalid-feedback" data-error="descripcion"></div>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="campo-mes-inicio">Mes inicio</label>
                    <select class="form-select" id="campo-mes-inicio" name="mes_inicio">
                        <option value="">Sin temporada</option>
                        @foreach (['Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'] as $i => $mes)
                            <option value="{{ $i + 1 }}">{{ $mes }}</option>
                        @endforeach
                    </select>
                    <div class="invalid-feedback" data-error="mes_inicio"></div>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="campo-mes-fin">Mes fin</label>
                    <select class="form-select" id="campo-mes-fin" name="mes_fin">
                        <option value="">Sin temporada</option>
                        @foreach (['Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'] as $i => $mes)
                            <option value="{{ $i + 1 }}">{{ $mes }}</option>
                        @endforeach
                    </select>
                    <div class="invalid-feedback" data-error="mes_fin"></div>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="campo-color">Color</label>
                    <input type="color" class="form-control form-control-color w-100" id="campo-color" name="color_hex" value="#E11D48" title="Color de la ocasión">
                    <div class="invalid-feedback" data-error="color_hex"></div>
                </div>
            </div>
        </form>

        <x-slot:pie>
            <button type="button" class="emp-btn-secundario" data-bs-dismiss="modal">Cancelar</button>
            <button type="submit" form="form-ocasion" class="emp-btn" id="btn-guardar">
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
    <script src="{{ asset('js/ocasiones.js') }}" defer></script>
@endpush
