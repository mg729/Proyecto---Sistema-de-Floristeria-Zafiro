@extends('layouts.admin')

@section('title', 'Inventario · Floristería Zafiro')
@section('titulo', 'Inventario por sucursal')
@section('subtitulo', 'Existencia actual de cada insumo contra su mínimo. La existencia la mueven las compras, los armados y las mermas.')

@push('styles')
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/taller.css') }}" rel="stylesheet">
@endpush

@section('content')
<div class="tl-pagina">
    @include('taller._menu')

    {{-- Buscador y semáforo filtran la tabla sin volver a consultar la base --}}
    <div class="tl-acciones">
        <div class="d-flex flex-wrap gap-2">
            <input type="search" id="filtroBuscar" class="form-control w-auto" placeholder="Buscar insumo" aria-label="Buscar insumo">
            <select id="filtroSemaforo" class="form-select w-auto" aria-label="Estado del stock">
                <option value="">Todos los estados</option>
                <option value="bajo">Bajo el mínimo</option>
                <option value="cerca">Cerca del mínimo</option>
                <option value="suficiente">Suficiente</option>
            </select>
        </div>
        <select id="filtroTienda" class="form-select w-auto" aria-label="Sucursal">
            @foreach ($tiendas as $tienda)
                <option value="{{ $tienda->id }}" @selected($tienda->id === $tiendaId)>{{ $tienda->nombre }} ({{ $tienda->codigo }})</option>
            @endforeach
        </select>
    </div>

<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3">
        <div class="tl-kpi zf-kpi"><small>Insumos en inventario</small><b class="zf-kpi-valor" id="kpiTotal">—</b></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="tl-kpi zf-kpi"><small>Bajo el mínimo</small><b class="zf-kpi-valor" id="kpiBajo">—</b></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="tl-kpi zf-kpi"><small>Cerca del mínimo</small><b class="zf-kpi-valor" id="kpiCerca">—</b></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="tl-kpi zf-kpi"><small>Lotes por vencer (3 días)</small><b class="zf-kpi-valor" id="kpiVencer">—</b></div>
    </div>
</div>

<div class="row g-3">
    <div class="col-12 col-xl-8">
        <div class="card h-100">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h2>Existencia actual</h2>
                <span class="small d-flex flex-wrap gap-1">
                    <span class="tl-chip tl-chip-rojo">Bajo el mínimo</span>
                    <span class="tl-chip tl-chip-amarillo">Cerca del mínimo</span>
                    <span class="tl-chip tl-chip-verde">Suficiente</span>
                </span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Insumo</th>
                            <th class="text-end">Existencia</th>
                            <th class="text-end">Mínimo</th>
                            <th>Estado</th>
                            <th>Ubicación</th>
                            <th class="text-end">Editar</th>
                        </tr>
                    </thead>
                    <tbody id="tablaInventario" data-url="{{ route('api.admin.inventario.index') }}">
                        <tr><td colspan="6" class="text-center py-4">Cargando…</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-12 col-xl-4">
        <div class="card h-100">
            <div class="card-header">
                <h2><i class="bi bi-exclamation-triangle"></i> Lotes por vencer</h2>
            </div>
            <ul class="list-group list-group-flush" id="listaPorVencer">
                <li class="list-group-item bg-transparent">Cargando…</li>
            </ul>

            {{-- Lotes ya vencidos con existencia: se pasan a merma con un botón --}}
            <div class="card-header border-top">
                <h2><i class="bi bi-trash3"></i> Lotes vencidos</h2>
            </div>
            <ul class="list-group list-group-flush" id="listaVencidos" data-merma="{{ route('api.admin.inventario.lotes.merma', ['lote' => 0]) }}">
                <li class="list-group-item bg-transparent">Cargando…</li>
            </ul>
        </div>
    </div>
</div>

{{-- Modal: solo mínimo y ubicación; la existencia no se edita a mano --}}
<div class="modal fade" id="modalInventario" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" id="formInventario" novalidate>
            <div class="modal-header">
                <h2 class="modal-title h5" id="tituloModalInventario">Editar inventario</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <p class="mb-3" id="existenciaModal"></p>
                <div class="mb-3">
                    <label class="form-label" for="inventarioMinimo">Existencia mínima</label>
                    <input type="number" id="inventarioMinimo" name="stock_minimo" class="form-control" min="0" step="0.01" required>
                </div>
                <div>
                    <label class="form-label" for="inventarioUbicacion">Ubicación</label>
                    <input type="text" id="inventarioUbicacion" name="ubicacion" class="form-control" maxlength="60">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-suave" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary">Guardar</button>
            </div>
        </form>
    </div>
</div>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/taller/utilidades.js') }}"></script>
    <script src="{{ asset('js/taller/inventario.js') }}"></script>
@endpush
