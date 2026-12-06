@extends('layouts.admin')

@section('title', 'Cupones · Floristería Zafiro')
@section('titulo', 'Cupones')
@section('subtitulo', 'Códigos de descuento que el cliente escribe en el carrito')

@push('styles')
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
@endpush

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
    <form method="GET" action="{{ route('admin.cupones.index') }}" class="d-flex flex-wrap align-items-end gap-2" role="search">
        <div>
            <label class="form-label small mb-1" for="buscarCupon">Buscar</label>
            <input type="search" class="form-control" id="buscarCupon" name="buscar" value="{{ $buscar }}"
                   placeholder="Código o descripción" maxlength="60" style="width: 260px;">
        </div>
        <div>
            <label class="form-label small mb-1" for="estadoCupon">Estado</label>
            <select class="form-select" id="estadoCupon" name="estado" style="width: 170px;" onchange="this.form.submit()">
                <option value="">Todos</option>
                @foreach (['vigente' => 'Vigentes', 'programado' => 'Programados', 'vencido' => 'Vencidos', 'inactivo' => 'Inactivos'] as $valor => $texto)
                    <option value="{{ $valor }}" @selected($estado === $valor)>{{ $texto }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn zf-boton-secundario"><i class="bi bi-search"></i> Buscar</button>
        @if ($buscar !== '' || $estado !== '')
           <a class="btn rounded-pill px-3" href="{{ route('admin.cupones.index') }}"
               style="--bs-btn-color: var(--zf-burgundy); --bs-btn-border-color: transparent; --bs-btn-hover-color: var(--zf-rosa-antiguo); --bs-btn-hover-bg: var(--zf-gris-rosado); --bs-btn-hover-border-color: transparent; --bs-btn-active-bg: var(--zf-rosa-suave);">
                <i class="bi bi-x-circle"></i> Limpiar
            </a>
        @endif
    </form>

    <button type="button" class="btn zf-boton-principal" id="btnNuevoCupon">
        <i class="bi bi-plus-lg"></i> Nuevo cupón
    </button>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle zf-tabla-admin">
            <thead>
                <tr>
                    <th>Código</th>
                    <th>Descuento</th>
                    <th class="text-end">Compra mínima</th>
                    <th>Vigencia</th>
                    <th class="text-end">Usos máx.</th>
                    <th>Estado</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody id="tablaCupones" data-tiendas='@json($tiendas->pluck('codigo', 'id'))'>
                @forelse ($cupones as $cupon)
                    <tr data-id="{{ $cupon->id }}" data-json='@json($cupon)'></tr>
                @empty
                    <tr data-vacio>
                        <td colspan="7" class="text-center py-4">
                            {{ $buscar !== '' || $estado !== '' ? 'No hay cupones que coincidan con la búsqueda.' : 'No hay cupones registrados.' }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($cupones->hasPages())
        <nav class="d-flex flex-wrap justify-content-between align-items-center gap-2 p-3 border-top"
             style="border-color: var(--zf-rosa-suave) !important;" aria-label="Páginas de cupones">
            <small>Mostrando {{ $cupones->firstItem() }}–{{ $cupones->lastItem() }} de {{ $cupones->total() }}</small>
            <ul class="pagination pagination-lg mb-0"
                style="--bs-pagination-color: var(--zf-musgo); --bs-pagination-hover-color: var(--zf-rosa-antiguo); --bs-pagination-active-bg: var(--zf-musgo); --bs-pagination-active-border-color: var(--zf-musgo); --bs-pagination-focus-box-shadow: 0 0 0 3px rgba(196, 69, 90, .2);">
                <li class="page-item {{ $cupones->onFirstPage() ? 'disabled' : '' }}">
                    <a class="page-link" href="{{ $cupones->previousPageUrl() ?? '#' }}" aria-label="Página anterior">&laquo;</a>
                </li>
                @foreach ($cupones->getUrlRange(1, $cupones->lastPage()) as $pagina => $url)
                    <li class="page-item {{ $pagina === $cupones->currentPage() ? 'active' : '' }}">
                        <a class="page-link" href="{{ $url }}" @if ($pagina === $cupones->currentPage()) aria-current="page" @endif>{{ $pagina }}</a>
                    </li>
                @endforeach
                <li class="page-item {{ $cupones->hasMorePages() ? '' : 'disabled' }}">
                    <a class="page-link" href="{{ $cupones->nextPageUrl() ?? '#' }}" aria-label="Página siguiente">&raquo;</a>
                </li>
            </ul>
        </nav>
    @endif
</div>
@endsection

@section('modales')
<div class="modal fade zf-modal" id="modalCupon" tabindex="-1" aria-labelledby="tituloModalCupon" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form class="modal-content" id="formCupon" novalidate>
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="tituloModalCupon">Nuevo cupón</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="cuponCodigo">Código</label>
                        <input class="form-control text-uppercase" id="cuponCodigo" name="codigo" maxlength="30">
                        <div class="invalid-feedback" data-error="codigo"></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="cuponTienda">Tienda</label>
                        <select class="form-select" id="cuponTienda" name="tienda_id">
                            <option value="">Todas las tiendas</option>
                            @foreach ($tiendas as $tienda)
                                <option value="{{ $tienda->id }}">{{ $tienda->codigo }}</option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback" data-error="tienda_id"></div>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="cuponDescripcion">Descripción</label>
                        <input class="form-control" id="cuponDescripcion" name="descripcion" maxlength="255">
                        <div class="invalid-feedback" data-error="descripcion"></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="cuponTipo">Tipo de descuento</label>
                        <select class="form-select" id="cuponTipo" name="tipo_descuento">
                            <option value="porcentaje">Porcentaje (%)</option>
                            <option value="monto_fijo">Monto fijo (L)</option>
                        </select>
                        <div class="invalid-feedback" data-error="tipo_descuento"></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="cuponValor">Valor</label>
                        <input class="form-control" id="cuponValor" name="valor" type="number" step="0.01" min="0.01">
                        <div class="invalid-feedback" data-error="valor"></div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="cuponMinimo">Compra mínima (L)</label>
                        <input class="form-control" id="cuponMinimo" name="monto_minimo" type="number" step="0.01" min="0" value="0">
                        <div class="invalid-feedback" data-error="monto_minimo"></div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="cuponUsosMax">Usos máximos</label>
                        <input class="form-control" id="cuponUsosMax" name="usos_maximos" type="number" min="1" placeholder="Sin límite">
                        <div class="invalid-feedback" data-error="usos_maximos"></div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="cuponUsosCliente">Usos por cliente</label>
                        <input class="form-control" id="cuponUsosCliente" name="usos_por_cliente" type="number" min="1" value="1">
                        <div class="invalid-feedback" data-error="usos_por_cliente"></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="cuponInicio">Inicio</label>
                        <input class="form-control" id="cuponInicio" name="fecha_inicio" type="datetime-local">
                        <div class="invalid-feedback" data-error="fecha_inicio"></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="cuponFin">Fin</label>
                        <input class="form-control" id="cuponFin" name="fecha_fin" type="datetime-local">
                        <div class="invalid-feedback" data-error="fecha_fin"></div>
                    </div>
                    <div class="col-12">
                        <input type="hidden" name="activo" value="0">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="cuponActivo" name="activo" value="1" checked>
                            <label class="form-check-label" for="cuponActivo">Activo</label>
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
    <script src="{{ asset('js/admin/cupones.js') }}"></script>
@endpush