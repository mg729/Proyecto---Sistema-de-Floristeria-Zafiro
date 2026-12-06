@extends('layouts.admin')

@section('title', 'Turnos y cupos · Floristería Zafiro')
@section('titulo', 'Turnos y cupos de entrega')
@section('subtitulo', 'Cuántas entregas aguanta cada turno en cada tienda')

@section('content')
    <div class="d-flex justify-content-end mb-3">
        <button type="button" class="btn zf-boton-principal" data-nuevo="#modalTurno">Nuevo turno</button>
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
        <table class="table table-bordered align-middle zf-tabla-admin" id="tablaTurnos" data-url="{{ route('api.admin.turnos.index') }}">
            <thead>
            <tr>
                <th>Turno</th>
                <th>Horario</th>
                <th>Cupo por tienda</th>
                <th>Estado</th>
                <th class="text-end">Acciones</th>
            </tr>
            </thead>
            <tbody>
            <tr><td colspan="5" class="text-center text-muted">Cargando…</td></tr>
            </tbody>
        </table>
    </div>

    <div class="modal fade zf-modal" id="modalTurno" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form id="formTurno" class="modal-content" data-tabla="tablaTurnos" data-url="{{ route('api.admin.turnos.index') }}" novalidate>
                <div class="modal-header">
                    <h5 class="modal-title">Turno de entrega</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label" for="turnoNombre">Nombre</label>
                        <input type="text" id="turnoNombre" name="nombre" class="form-control" maxlength="30" required>
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="row">
                        <div class="col mb-3">
                            <label class="form-label" for="turnoInicio">Hora de inicio</label>
                            <input type="time" id="turnoInicio" name="hora_inicio" class="form-control" required>
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="col mb-3">
                            <label class="form-label" for="turnoFin">Hora de fin</label>
                            <input type="time" id="turnoFin" name="hora_fin" class="form-control" required>
                            <div class="invalid-feedback"></div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="turnoTienda">Tienda</label>
                        <select id="turnoTienda" name="tienda_id" class="form-select" required>
                            @foreach ($tiendas as $t)
                                <option value="{{ $t->id }}">{{ $t->nombre }}</option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="turnoCupo">Cupo máximo (entregas por día)</label>
                        <input type="number" id="turnoCupo" min="1" max="500" name="cupo_maximo" class="form-control" required>
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="form-check">
                        <input type="checkbox" name="activo" value="1" class="form-check-input" id="turnoActivo" checked>
                        <label class="form-check-label" for="turnoActivo">Activo en esa tienda</label>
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
