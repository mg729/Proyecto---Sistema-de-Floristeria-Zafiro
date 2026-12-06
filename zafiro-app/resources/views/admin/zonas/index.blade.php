@extends('layouts.admin')

@section('title', 'Zonas y tarifas · Floristería Zafiro')
@section('titulo', 'Zonas y tarifas de envío')
@section('subtitulo', 'Cuánto cuesta enviar a cada zona desde cada tienda')

@section('content')
    <div class="d-flex justify-content-end mb-3">
        <button type="button" class="btn zf-boton-principal" data-nuevo="#modalZona">Nueva zona</button>
    </div>

    <div class="row g-2 mb-3">
        <div class="col-md-6">
            <input type="search" id="filtroBuscar" class="form-control" placeholder="Buscar…">
        </div>
        <div class="col-md-3">
            <select id="filtroEstado" class="form-select">
                <option value="">Todos</option>
                <option value="1">Activos</option>
                <option value="0">Inactivos</option>
            </select>
        </div>
    </div>

    <div id="alertaAgenda"></div>

    <div class="table-responsive">
        <table class="table table-bordered align-middle zf-tabla-admin" id="tablaZonas" data-url="{{ route('api.admin.zonas.index') }}">
            <thead>
            <tr>
                <th>Zona</th>
                <th>Municipio</th>
                <th>Tarifas por tienda</th>
                <th>Estado</th>
                <th class="text-end">Acciones</th>
            </tr>
            </thead>
            <tbody>
            <tr><td colspan="5" class="text-center text-muted">Cargando…</td></tr>
            </tbody>
        </table>
    </div>

    <div class="modal fade zf-modal" id="modalZona" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form id="formZona" class="modal-content" data-tabla="tablaZonas" data-url="{{ route('api.admin.zonas.index') }}" novalidate>
                <div class="modal-header">
                    <h5 class="modal-title">Zona de entrega</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label" for="zonaNombre">Nombre</label>
                        <input type="text" id="zonaNombre" name="nombre" class="form-control" maxlength="100" required>
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="zonaMunicipio">Municipio</label>
                        <select id="zonaMunicipio" name="municipio_id" class="form-select" required>
                            @foreach ($municipios as $m)
                                <option value="{{ $m->id }}">{{ $m->nombre }}</option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="zonaTienda">Tienda que envía</label>
                        <select id="zonaTienda" name="tienda_id" class="form-select" required>
                            @foreach ($tiendas as $t)
                                <option value="{{ $t->id }}">{{ $t->nombre }}</option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="row">
                        <div class="col mb-3">
                            <label class="form-label" for="zonaCosto">Costo de envío (L)</label>
                            <input type="number" id="zonaCosto" step="0.01" min="0" name="costo" class="form-control" required>
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="col mb-3">
                            <label class="form-label" for="zonaTiempo">Tiempo estimado (min)</label>
                            <input type="number" id="zonaTiempo" min="1" max="600" name="tiempo_estimado_min" class="form-control" required>
                            <div class="invalid-feedback"></div>
                        </div>
                    </div>
                    <div class="form-check">
                        <input type="checkbox" name="activo" value="1" class="form-check-input" id="zonaActivo" checked>
                        <label class="form-check-label" for="zonaActivo">Activa</label>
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
    <script src="{{ asset('js/admin/agenda.js') }}"></script>
@endpush
