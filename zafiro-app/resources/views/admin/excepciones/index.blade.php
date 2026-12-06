@extends('layouts.admin')

@section('title', 'Excepciones de agenda · Floristería Zafiro')
@section('titulo', 'Excepciones de agenda')
@section('subtitulo', 'Feriados, 14 de febrero y días con otro cupo')

@section('content')
    <div class="d-flex justify-content-end mb-3">
        <button type="button" class="btn zf-boton-principal" data-nuevo="#modalExcepcion">Nueva excepción</button>
    </div>

    <div class="row g-2 mb-3">
        <div class="col-md-6">
            <input type="search" id="filtroBuscar" class="form-control" placeholder="Buscar…">
        </div>
    </div>

    <div id="alertaAgenda"></div>

    <div class="table-responsive">
        <table class="table table-bordered align-middle zf-tabla-admin" id="tablaExcepciones" data-url="{{ route('api.admin.excepciones.index') }}">
            <thead>
            <tr>
                <th>Fecha</th>
                <th>Tienda</th>
                <th>Turno</th>
                <th>Cupo ese día</th>
                <th>Motivo</th>
                <th class="text-end">Acciones</th>
            </tr>
            </thead>
            <tbody>
            <tr><td colspan="6" class="text-center text-muted">Cargando…</td></tr>
            </tbody>
        </table>
    </div>

    <div class="modal fade zf-modal" id="modalExcepcion" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form id="formExcepcion" class="modal-content" data-tabla="tablaExcepciones" data-url="{{ route('api.admin.excepciones.index') }}" novalidate>
                <div class="modal-header">
                    <h5 class="modal-title">Excepción de agenda</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label" for="excTienda">Tienda</label>
                        <select id="excTienda" name="tienda_id" class="form-select" required>
                            @foreach ($tiendas as $t)
                                <option value="{{ $t->id }}">{{ $t->nombre }}</option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="excTurno">Turno</label>
                        <select id="excTurno" name="turno_entrega_id" class="form-select" required>
                            @foreach ($turnos as $tr)
                                <option value="{{ $tr->id }}">{{ $tr->nombre }}</option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="row">
                        <div class="col mb-3">
                            <label class="form-label" for="excFecha">Fecha</label>
                            <input type="date" id="excFecha" name="fecha" class="form-control" required>
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="col mb-3">
                            <label class="form-label" for="excCupo">Cupo ese día</label>
                            <input type="number" id="excCupo" min="0" max="500" name="cupo_maximo" class="form-control" required>
                            <div class="form-text">0 cierra el turno ese día.</div>
                            <div class="invalid-feedback"></div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="excMotivo">Motivo</label>
                        <input type="text" id="excMotivo" name="motivo" class="form-control" maxlength="150" required>
                        <div class="invalid-feedback"></div>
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
