@extends('layouts.admin')

@section('title', 'Plantillas de tarjeta · Floristería Zafiro')
@section('titulo', 'Plantillas de tarjeta')
@section('subtitulo', 'Estilos para la tarjeta de dedicatoria que acompaña el arreglo')

@push('styles')
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
@endpush

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
    <form method="GET" action="{{ route('admin.plantillas.index') }}" class="d-flex flex-wrap align-items-end gap-2" role="search">
        <div>
            <label class="form-label small mb-1" for="buscarPlantilla">Buscar</label>
            <input type="search" class="form-control" id="buscarPlantilla" name="buscar" value="{{ $buscar }}"
                   placeholder="Nombre, fuente u ocasión" maxlength="60" style="width: 260px;">
        </div>
        <div>
            <label class="form-label small mb-1" for="estadoPlantilla">Estado</label>
            <select class="form-select" id="estadoPlantilla" name="estado" style="width: 170px;" onchange="this.form.submit()">
                <option value="">Todas</option>
                @foreach (['activa' => 'Activas', 'inactiva' => 'Inactivas'] as $valor => $texto)
                    <option value="{{ $valor }}" @selected($estado === $valor)>{{ $texto }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn zf-boton-secundario"><i class="bi bi-search"></i> Buscar</button>
        @if ($buscar !== '' || $estado !== '')
               <a class="btn rounded-pill px-3" href="{{ route('admin.plantillas.index') }}"
               style="--bs-btn-color: var(--zf-burgundy); --bs-btn-border-color: transparent; --bs-btn-hover-color: var(--zf-rosa-antiguo); --bs-btn-hover-bg: var(--zf-gris-rosado); --bs-btn-hover-border-color: transparent; --bs-btn-active-bg: var(--zf-rosa-suave);">
                <i class="bi bi-x-circle"></i> Limpiar
            </a>
        @endif
    </form>

    <button type="button" class="btn zf-boton-principal" id="btnNuevaPlantilla">
        <i class="bi bi-plus-lg"></i> Nueva plantilla
    </button>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle zf-tabla-admin">
            <thead>
                <tr>
                    <th>Plantilla</th>
                    <th>Ocasión</th>
                    <th>Fuente</th>
                    <th>Color del texto</th>
                    <th>Estado</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody id="tablaPlantillas">
                @forelse ($plantillas as $plantilla)
                    <tr data-id="{{ $plantilla->id }}" data-json='@json($plantilla)'></tr>
                @empty
                    <tr data-vacio>
                        <td colspan="6" class="text-center py-4">
                            {{ $buscar !== '' || $estado !== '' ? 'No hay plantillas que coincidan con la búsqueda.' : 'No hay plantillas registradas.' }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($plantillas->hasPages())
        <nav class="d-flex flex-wrap justify-content-between align-items-center gap-2 p-3 border-top"
             style="border-color: var(--zf-rosa-suave) !important;" aria-label="Páginas de plantillas">
            <small>Mostrando {{ $plantillas->firstItem() }}–{{ $plantillas->lastItem() }} de {{ $plantillas->total() }}</small>
            <ul class="pagination pagination-lg mb-0"
                style="--bs-pagination-color: var(--zf-musgo); --bs-pagination-hover-color: var(--zf-rosa-antiguo); --bs-pagination-active-bg: var(--zf-musgo); --bs-pagination-active-border-color: var(--zf-musgo); --bs-pagination-focus-box-shadow: 0 0 0 3px rgba(196, 69, 90, .2);">
                <li class="page-item {{ $plantillas->onFirstPage() ? 'disabled' : '' }}">
                    <a class="page-link" href="{{ $plantillas->previousPageUrl() ?? '#' }}" aria-label="Página anterior">&laquo;</a>
                </li>
                @foreach ($plantillas->getUrlRange(1, $plantillas->lastPage()) as $pagina => $url)
                    <li class="page-item {{ $pagina === $plantillas->currentPage() ? 'active' : '' }}">
                        <a class="page-link" href="{{ $url }}" @if ($pagina === $plantillas->currentPage()) aria-current="page" @endif>{{ $pagina }}</a>
                    </li>
                @endforeach
                <li class="page-item {{ $plantillas->hasMorePages() ? '' : 'disabled' }}">
                    <a class="page-link" href="{{ $plantillas->nextPageUrl() ?? '#' }}" aria-label="Página siguiente">&raquo;</a>
                </li>
            </ul>
        </nav>
    @endif
</div>
@endsection

@section('modales')
<div class="modal fade zf-modal" id="modalPlantilla" tabindex="-1" aria-labelledby="tituloModalPlantilla" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable">
        <form class="modal-content" id="formPlantilla" novalidate>
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="tituloModalPlantilla">Nueva plantilla</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label" for="plantillaNombre">Nombre</label>
                        <input class="form-control" id="plantillaNombre" name="nombre" maxlength="80">
                        <div class="invalid-feedback" data-error="nombre"></div>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="plantillaOcasion">Ocasión</label>
                        <select class="form-select" id="plantillaOcasion" name="ocasion_id">
                            <option value="">Cualquier ocasión</option>
                            @foreach ($ocasiones as $ocasion)
                                <option value="{{ $ocasion->id }}">{{ $ocasion->nombre }}</option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback" data-error="ocasion_id"></div>
                    </div>
                    <div class="col-8">
                        <label class="form-label" for="plantillaFuente">Fuente</label>
                        <input class="form-control" id="plantillaFuente" name="fuente" maxlength="60" value="Georgia" list="listaFuentes">
                        <datalist id="listaFuentes">
                            <option value="Georgia">
                            <option value="Fraunces">
                            <option value="Nunito Sans">
                            <option value="Times New Roman">
                            <option value="Arial">
                        </datalist>
                        <div class="invalid-feedback" data-error="fuente"></div>
                    </div>
                    <div class="col-4">
                        <label class="form-label" for="plantillaColor">Color</label>
                        <input class="form-control form-control-color w-100" id="plantillaColor" name="color_texto" type="color" value="#333333">
                        <div class="invalid-feedback" data-error="color_texto"></div>
                    </div>
                    <div class="col-12">
                        <span class="form-label d-block">Vista previa</span>
                        <div class="rounded-3 p-4 text-center" style="background: var(--zf-gris-rosado);">
                            <p class="fs-4 mb-1" id="vistaPreviaTexto">Con todo mi cariño</p>
                            <small id="vistaPreviaNombre"></small>
                        </div>
                    </div>
                    <div class="col-12">
                        <input type="hidden" name="activo" value="0">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="plantillaActivo" name="activo" value="1" checked>
                            <label class="form-check-label" for="plantillaActivo">Activa</label>
                        </div>
                        <div class="invalid-feedback" data-error="activo"></div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn zf-boton-secundario" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn zf-boton-principal">Guardar</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/i3-utilidades.js') }}"></script>
    <script src="{{ asset('js/admin/plantillas.js') }}"></script>
@endpush