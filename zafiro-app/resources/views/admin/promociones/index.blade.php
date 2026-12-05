@extends('layouts.admin')

@section('title', 'Promociones · Floristería Zafiro')
@section('titulo', 'Promociones')
@section('subtitulo', 'Descuentos automáticos por ocasión o para arreglos específicos')

@push('styles')
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
@endpush

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
    <form method="GET" action="{{ route('admin.promociones.index') }}" class="d-flex flex-wrap align-items-end gap-2" role="search">
        <div>
            <label class="form-label small mb-1" for="buscarPromocion">Buscar</label>
            <input type="search" class="form-control" id="buscarPromocion" name="buscar" value="{{ $buscar }}"
                   placeholder="Nombre, descripción u ocasión" maxlength="60" style="width: 260px;">
        </div>
        <div>
            <label class="form-label small mb-1" for="estadoPromocion">Estado</label>
            <select class="form-select" id="estadoPromocion" name="estado" style="width: 170px;" onchange="this.form.submit()">
                <option value="">Todos</option>
                @foreach (['vigente' => 'Vigentes', 'programado' => 'Programadas', 'vencido' => 'Vencidas', 'inactivo' => 'Inactivas'] as $valor => $texto)
                    <option value="{{ $valor }}" @selected($estado === $valor)>{{ $texto }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn zf-boton-secundario"><i class="bi bi-search"></i> Buscar</button>
        @if ($buscar !== '' || $estado !== '')
           <a class="btn rounded-pill px-3" href="{{ route('admin.promociones.index') }}"
               style="--bs-btn-color: var(--zf-burgundy); --bs-btn-border-color: transparent; --bs-btn-hover-color: var(--zf-rosa-antiguo); --bs-btn-hover-bg: var(--zf-gris-rosado); --bs-btn-hover-border-color: transparent; --bs-btn-active-bg: var(--zf-rosa-suave);">
                <i class="bi bi-x-circle"></i> Limpiar
            </a>
        @endif
    </form>

    <button type="button" class="btn zf-boton-principal" id="btnNuevaPromocion">
        <i class="bi bi-plus-lg"></i> Nueva promoción
    </button>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle zf-tabla-admin">
            <thead>
                <tr>
                    <th>Promoción</th>
                    <th>Descuento</th>
                    <th>Se aplica a</th>
                    <th>Vigencia</th>
                    <th>Estado</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody id="tablaPromociones">
                @forelse ($promociones as $promocion)
                    <tr data-id="{{ $promocion->id }}" data-json='@json($promocion)'></tr>
                @empty
                    <tr data-vacio>
                        <td colspan="6" class="text-center py-4">
                            {{ $buscar !== '' || $estado !== '' ? 'No hay promociones que coincidan con la búsqueda.' : 'No hay promociones registradas.' }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@section('modales')
<div class="modal fade zf-modal" id="modalPromocion" tabindex="-1" aria-labelledby="tituloModalPromocion" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form class="modal-content" id="formPromocion" novalidate>
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="tituloModalPromocion">Nueva promoción</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label" for="promoNombre">Nombre</label>
                        <input class="form-control" id="promoNombre" name="nombre" maxlength="120">
                        <div class="invalid-feedback" data-error="nombre"></div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="promoTienda">Tienda</label>
                        <select class="form-select" id="promoTienda" name="tienda_id">
                            <option value="">Todas las tiendas</option>
                            @foreach ($tiendas as $tienda)
                                <option value="{{ $tienda->id }}">{{ $tienda->codigo }}</option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback" data-error="tienda_id"></div>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="promoDescripcion">Descripción</label>
                        <input class="form-control" id="promoDescripcion" name="descripcion" maxlength="255">
                        <div class="invalid-feedback" data-error="descripcion"></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="promoTipo">Tipo de descuento</label>
                        <select class="form-select" id="promoTipo" name="tipo_descuento">
                            <option value="porcentaje">Porcentaje (%)</option>
                            <option value="monto_fijo">Monto fijo (L)</option>
                        </select>
                        <div class="invalid-feedback" data-error="tipo_descuento"></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="promoValor">Valor</label>
                        <input class="form-control" id="promoValor" name="valor" type="number" step="0.01" min="0.01">
                        <div class="invalid-feedback" data-error="valor"></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="promoInicio">Inicio</label>
                        <input class="form-control" id="promoInicio" name="fecha_inicio" type="datetime-local">
                        <div class="invalid-feedback" data-error="fecha_inicio"></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="promoFin">Fin</label>
                        <input class="form-control" id="promoFin" name="fecha_fin" type="datetime-local">
                        <div class="invalid-feedback" data-error="fecha_fin"></div>
                    </div>

                    <div class="col-12">
                        <span class="form-label d-block">¿A qué se aplica?</span>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="destino" id="destinoOcasion" value="ocasion" checked>
                            <label class="form-check-label" for="destinoOcasion">A una ocasión</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="destino" id="destinoArreglos" value="arreglos">
                            <label class="form-check-label" for="destinoArreglos">A arreglos específicos</label>
                        </div>
                    </div>

                    <div class="col-12" data-destino="ocasion">
                        <label class="form-label" for="promoOcasion">Ocasión</label>
                        <select class="form-select" id="promoOcasion" name="ocasion_id">
                            <option value="">Elija una ocasión</option>
                            @foreach ($ocasiones as $ocasion)
                                <option value="{{ $ocasion->id }}">{{ $ocasion->nombre }}</option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback" data-error="ocasion_id"></div>
                    </div>

                    <div class="col-12 d-none" data-destino="arreglos">
                        <span class="form-label d-block">Arreglos</span>
                        <div class="border rounded-3 p-2" style="max-height: 220px; overflow-y: auto; border-color: var(--zf-rosa-suave) !important;">
                            @forelse ($arreglos as $arreglo)
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="arreglos[]" value="{{ $arreglo->id }}" id="promoArreglo{{ $arreglo->id }}">
                                    <label class="form-check-label" for="promoArreglo{{ $arreglo->id }}">{{ $arreglo->nombre }}</label>
                                </div>
                            @empty
                                <p class="small mb-0">Todavía no hay arreglos registrados.</p>
                            @endforelse
                        </div>
                        <div class="invalid-feedback" data-error="arreglos"></div>
                    </div>

                    <div class="col-12">
                        <input type="hidden" name="activo" value="0">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="promoActivo" name="activo" value="1" checked>
                            <label class="form-check-label" for="promoActivo">Activa</label>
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
    <script src="{{ asset('js/admin/promociones.js') }}"></script>
@endpush