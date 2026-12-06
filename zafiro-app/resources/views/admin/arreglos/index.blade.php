@extends('layouts.admin')

@section('title', 'Arreglos · Floristería Zafiro')
@section('titulo', 'Arreglos')
@section('subtitulo', 'Catálogo de arreglos, variantes y precios')

@push('styles')
    <link href="{{ asset('css/empleados.css') }}" rel="stylesheet">
    <style>
        .arr-variantes { display:flex; flex-direction:column; gap:.35rem; }
        .arr-variante { font-size:.85rem; color:#555; }
        .arr-img { width:44px; height:44px; object-fit:cover; border-radius:10px; background:#f3e8ea; }
        .arr-ocasion { display:inline-block; padding:.15rem .5rem; border-radius:999px; background:#f6e8ec; color:#800020; font-size:.72rem; margin:.1rem .15rem .1rem 0; }
        .arr-checks { display:grid; grid-template-columns:repeat(auto-fill,minmax(180px,1fr)); gap:.35rem .75rem; max-height:180px; overflow:auto; padding:.25rem 0; }
        .arr-var-fila { display:grid; grid-template-columns:1.2fr 1fr 1fr auto; gap:.5rem; align-items:start; margin-bottom:.5rem; }
        .arr-var-fila .form-control,.arr-var-fila .form-select { font-size:.9rem; }
        @media (max-width: 767px){ .arr-var-fila{ grid-template-columns:1fr 1fr; } }
    </style>
@endpush

@section('content')
    <div id="arreglos"
         data-url-listar="{{ route('api.admin.arreglos.index') }}"
         data-url-base="{{ route('api.admin.arreglos.index') }}">

        <div class="emp-filtros mb-3">
            <div class="emp-filtro-buscar">
                <label class="form-label small text-muted" for="filtro-buscar">Buscar</label>
                <div class="emp-buscador">
                    <i class="bi bi-search"></i>
                    <input type="search" id="filtro-buscar" class="form-control" placeholder="Nombre o descripción">
                </div>
            </div>
            <div>
                <label class="form-label small text-muted" for="filtro-formato">Formato</label>
                <select id="filtro-formato" class="form-select">
                    <option value="">Todos</option>
                    @foreach ($formatos as $formato)
                        <option value="{{ $formato->id }}">{{ $formato->nombre }}</option>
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
                <i class="bi bi-plus-lg"></i> Nuevo arreglo
            </button>
        </div>

        <div id="alerta-arreglos"></div>

        <x-tabla-admin id="tabla-arreglos" :cabeceras="['Arreglo', 'Formato', 'Variantes / precio', 'Ocasiones', 'Estado', 'Acciones']">
            <tr><td colspan="6" class="text-center text-muted py-4">Cargando arreglos...</td></tr>
            <x-slot:pie>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <small class="text-muted" id="resumen-paginas"></small>
                    <nav aria-label="Páginas de arreglos"><ul class="emp-paginacion" id="paginacion"></ul></nav>
                </div>
            </x-slot:pie>
        </x-tabla-admin>
    </div>
@endsection

@section('modales')
    <x-modal id="modalArreglo" titulo="Nuevo arreglo" tamano="modal-xl">
        <form id="form-arreglo" novalidate enctype="multipart/form-data">
            <div class="row g-3">
                <div class="col-md-7">
                    <label class="form-label" for="campo-nombre">Nombre</label>
                    <input type="text" class="form-control" id="campo-nombre" name="nombre" maxlength="120">
                    <div class="invalid-feedback" data-error="nombre"></div>
                </div>
                <div class="col-md-5">
                    <label class="form-label" for="campo-formato">Formato</label>
                    <select class="form-select" id="campo-formato" name="formato_arreglo_id">
                        <option value="">Selecciona un formato</option>
                        @foreach ($formatos as $formato)
                            <option value="{{ $formato->id }}">{{ $formato->nombre }}</option>
                        @endforeach
                    </select>
                    <div class="invalid-feedback" data-error="formato_arreglo_id"></div>
                </div>
                <div class="col-12">
                    <label class="form-label" for="campo-descripcion">Descripción</label>
                    <textarea class="form-control" id="campo-descripcion" name="descripcion" rows="2" maxlength="5000"></textarea>
                    <div class="invalid-feedback" data-error="descripcion"></div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="campo-descripcion-botanica">Descripción botánica</label>
                    <textarea class="form-control" id="campo-descripcion-botanica" name="descripcion_botanica" rows="2" maxlength="5000"></textarea>
                    <div class="invalid-feedback" data-error="descripcion_botanica"></div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="campo-cuidados">Cuidados</label>
                    <textarea class="form-control" id="campo-cuidados" name="cuidados" rows="2" maxlength="5000"></textarea>
                    <div class="invalid-feedback" data-error="cuidados"></div>
                </div>
                <div class="col-12 d-flex gap-4">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" id="campo-destacado" name="destacado" value="1">
                        <label class="form-check-label" for="campo-destacado">Destacado</label>
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" id="campo-activo" name="activo" value="1" checked>
                        <label class="form-check-label" for="campo-activo">Activo</label>
                    </div>
                </div>

                <div class="col-12">
                    <label class="form-label">Ocasiones</label>
                    <div class="arr-checks">
                        @foreach ($ocasiones as $ocasion)
                            <label class="form-check">
                                <input class="form-check-input" type="checkbox" name="ocasiones[]" value="{{ $ocasion->id }}">
                                <span class="form-check-label">{{ $ocasion->nombre }}</span>
                            </label>
                        @endforeach
                    </div>
                    <div class="invalid-feedback d-block" data-error="ocasiones"></div>
                </div>

                <div class="col-12">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <label class="form-label mb-0">Variantes / precios</label>
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="btn-agregar-variante"><i class="bi bi-plus-lg"></i> Agregar variante</button>
                    </div>
                    <div id="variantes-contenedor"></div>
                    <div class="invalid-feedback d-block" data-error="variantes"></div>
                </div>

                <div class="col-12">
                    <label class="form-label" for="campo-imagenes">Agregar imágenes</label>
                    <input type="file" class="form-control" id="campo-imagenes" name="imagenes_nuevas[]" accept=".jpg,.jpeg,.png,.webp" multiple>
                    <div class="form-text">JPG, PNG o WEBP. Las nuevas imágenes se agregan al arreglo.</div>
                    <div class="invalid-feedback" data-error="imagenes_nuevas"></div>
                    <div id="imagenes-actuales" class="d-flex flex-wrap gap-2 mt-2"></div>
                </div>
            </div>
        </form>
        <x-slot:pie>
            <button type="button" class="emp-btn-secundario" data-bs-dismiss="modal">Cancelar</button>
            <button type="submit" form="form-arreglo" class="emp-btn" id="btn-guardar">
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
    <script>
        window.ZAFIRO_TAMANOS = @json($tamanos->map(fn ($t) => ['id' => $t->id, 'nombre' => $t->nombre])->values());
    </script>
    <script src="{{ asset('js/arreglos-admin.js') }}" defer></script>
@endpush
