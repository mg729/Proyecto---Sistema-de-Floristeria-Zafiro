@extends('layouts.app')

@section('content')
    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2>Turnos y Cupos</h2>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTurno" onclick="abrirModalTurno()">Nuevo Turno</button>
        </div>

        <div id="alertaAgenda"></div>

        <div class="table-responsive">
            <table class="table table-bordered align-middle" id="tablaTurnos">
                <thead>
                <tr>
                    <th>Nombre</th>
                    <th>Horario</th>
                    <th>Cupos por Tienda</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
                </thead>
                <tbody>
                @foreach($turnos as $turno)
                    <tr data-id="{{ $turno->id }}">
                        <td>{{ $turno->nombre }}</td>
                        <td>{{ $turno->hora_inicio }} - {{ $turno->hora_fin }}</td>
                        <td>
                            @foreach($turno->cupos as $c)
                                <span class="badge bg-info text-dark">{{ $c->tienda->codigo ?? '' }}: {{ $c->cupo_maximo }}</span>
                            @endforeach
                        </td>
                        <td>{{ $turno->activo ? 'Activo' : 'Inactivo' }}</td>
                        <td>
                            <button class="btn btn-sm btn-warning" onclick='editarTurno(@json($turno))'>Editar</button>
                            <button class="btn btn-sm btn-danger" onclick="desactivarRegistro('/admin/turnos/{{ $turno->id }}', 'tablaTurnos')">Desactivar</button>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="modal fade" id="modalTurno" tabindex="-1">
        <div class="modal-dialog">
            <form id="formTurno" class="modal-content" data-url="/admin/turnos">
                <div class="modal-header">
                    <h5 class="modal-title">Turno de Entrega</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nombre</label>
                        <input type="text" name="nombre" class="form-control" required>
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="row">
                        <div class="col mb-3">
                            <label class="form-label">Hora Inicio</label>
                            <input type="time" name="hora_inicio" class="form-control" required>
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="col mb-3">
                            <label class="form-label">Hora Fin</label>
                            <input type="time" name="hora_fin" class="form-control" required>
                            <div class="invalid-feedback"></div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Tienda</label>
                        <select name="tienda_id" class="form-select" required>
                            @foreach($tiendas as $t)
                                <option value="{{ $t->id }}">{{ $t->nombre }}</option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Cupo Máximo</label>
                        <input type="number" min="1" name="cupo_maximo" class="form-control" required>
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="form-check">
                        <input type="hidden" name="activo" value="0">
                        <input type="checkbox" name="activo" value="1" class="form-check-input" id="turnoActivo" checked>
                        <label class="form-check-label" for="turnoActivo">Activo</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/admin/agenda.js') }}"></script>
@endpush
