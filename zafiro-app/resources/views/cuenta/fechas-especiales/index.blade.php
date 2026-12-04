@extends('taller.layout-temporal')

@section('titulo', 'Mis fechas especiales')

@section('contenido')
<div class="zf-titulo">
    <div>
        <h1>Mis fechas especiales</h1>
        <p>Te avisamos antes de cada fecha para que no se te pase el detalle.</p>
    </div>
    <button type="button" class="btn btn-primary" id="btnNuevaFecha">
        <i class="bi bi-plus-lg"></i> Nueva fecha
    </button>
</div>

<div class="row g-3">
    <div class="col-12 col-xl-4">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h2><i class="bi bi-calendar-heart"></i> Próximos 15 días</h2>
                <span class="zf-contador" id="cuentaProximas">0</span>
            </div>
            <ul class="list-group list-group-flush" id="listaProximas">
                <li class="list-group-item bg-transparent">Cargando…</li>
            </ul>
        </div>
    </div>

    <div class="col-12 col-xl-8">
        <div class="card h-100">
            <div class="card-header">
                <h2>Todas mis fechas</h2>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Fecha especial</th>
                            <th>Fecha</th>
                            <th>Ocasión</th>
                            <th>Aviso</th>
                            <th>Estado</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody id="tablaFechas">
                        @forelse ($fechas as $fecha)
                            <tr data-id="{{ $fecha->id }}" data-json='@json($fecha)'></tr>
                        @empty
                            <tr data-vacio><td colspan="6" class="text-center py-4">Todavía no tienes fechas especiales.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalFecha" tabindex="-1" aria-labelledby="tituloModalFecha" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable">
        <form class="modal-content" id="formFecha" novalidate>
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="tituloModalFecha">Nueva fecha especial</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label" for="fechaTitulo">¿Qué se celebra?</label>
                        <input class="form-control" id="fechaTitulo" name="titulo" maxlength="120" placeholder="Cumpleaños de mamá">
                        <div class="invalid-feedback" data-error="titulo"></div>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="fechaPersona">Persona</label>
                        <input class="form-control" id="fechaPersona" name="nombre_persona" maxlength="120">
                        <div class="invalid-feedback" data-error="nombre_persona"></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="fechaFecha">Fecha</label>
                        <input class="form-control" id="fechaFecha" name="fecha" type="date">
                        <div class="invalid-feedback" data-error="fecha"></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="fechaOcasion">Ocasión</label>
                        <select class="form-select" id="fechaOcasion" name="ocasion_id">
                            <option value="">Sin ocasión</option>
                            @foreach ($ocasiones as $ocasion)
                                <option value="{{ $ocasion->id }}">{{ $ocasion->nombre }}</option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback" data-error="ocasion_id"></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="fechaAnticipacion">Avisarme (días antes)</label>
                        <input class="form-control" id="fechaAnticipacion" name="dias_anticipacion" type="number" min="0" max="255" value="7">
                        <div class="invalid-feedback" data-error="dias_anticipacion"></div>
                    </div>
                    <div class="col-md-6 d-flex align-items-end">
                        <div>
                            <input type="hidden" name="es_anual" value="0">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" role="switch" id="fechaAnual" name="es_anual" value="1" checked>
                                <label class="form-check-label" for="fechaAnual">Se repite cada año</label>
                            </div>
                            <div class="invalid-feedback" data-error="es_anual"></div>
                        </div>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="fechaNotas">Notas</label>
                        <input class="form-control" id="fechaNotas" name="notas" maxlength="255" placeholder="Le gustan los girasoles">
                        <div class="invalid-feedback" data-error="notas"></div>
                    </div>
                    <div class="col-12">
                        <input type="hidden" name="activo" value="0">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="fechaActivo" name="activo" value="1" checked>
                            <label class="form-check-label" for="fechaActivo">Recordatorio activo</label>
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
    <script src="{{ asset('js/cuenta/fechas-especiales.js') }}"></script>
@endpush