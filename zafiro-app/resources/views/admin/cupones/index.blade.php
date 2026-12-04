@extends('taller.layout-temporal')

@section('titulo', 'Cupones')

@section('contenido')
<div class="zf-titulo">
    <div>
        <h1>Cupones</h1>
        <p>Códigos de descuento que el cliente escribe en el carrito.</p>
    </div>
    <button type="button" class="btn btn-primary" id="btnNuevoCupon">
        <i class="bi bi-plus-lg"></i> Nuevo cupón
    </button>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle">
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
                    <tr data-vacio><td colspan="7" class="text-center py-4">No hay cupones registrados.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($cupones->hasPages())
        <nav class="d-flex flex-wrap justify-content-between align-items-center gap-2 p-3 border-top"
             style="border-color: var(--zf-rosa-suave) !important;" aria-label="Páginas de cupones">
            <small>Mostrando {{ $cupones->firstItem() }}–{{ $cupones->lastItem() }} de {{ $cupones->total() }}</small>
            <ul class="pagination pagination mb-0"
                style="--bs-pagination-color: var(--zf-verde); --bs-pagination-hover-color: var(--zf-rosa-antiguo); --bs-pagination-active-bg: var(--zf-verde); --bs-pagination-active-border-color: var(--zf-verde); --bs-pagination-focus-box-shadow: 0 0 0 3px rgba(196, 69, 90, .2);">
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

<div class="modal fade" id="modalCupon" tabindex="-1" aria-labelledby="tituloModalCupon" aria-hidden="true">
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
                <button type="button" class="btn btn-suave" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary">Guardar</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/i3-utilidades.js') }}"></script>
    <script src="{{ asset('js/admin/cupones.js') }}"></script>
@endpush