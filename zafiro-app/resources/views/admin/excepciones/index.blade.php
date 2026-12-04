@extends('layouts.app')

@section('content')
    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2>Excepciones de Agenda</h2>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalExcepcion" onclick="abrirModalExcepcion()">Nueva Excepción</button>
        </div>

        <div id="alertaAgenda"></div>

        <div class="table-responsive">
            <table class="table table-bordered align-middle" id="tablaExcepciones">
                <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Tienda</th>
                    <th>Turno</th>
                    <th>Motivo</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
                </thead>
                <tbody>
                @foreach($excepciones as $exc)
                    <tr data-id="{{ $exc->id }}">
                        <td>{{ $exc->fecha }}</td>
                        <td>{{ $exc->tienda->nombre ?? '-' }}</td>
                        <td>{{ $exc->turno->nombre ?? '-' }}</td>
                        <td>{{ $exc->motivo }}</td>
                        <td>{{ $exc->activo ? 'Activa' : 'Inactiva' }}</td>
                        <td>
                            <button class="btn btn-sm btn-warning" onclick='editarExcepcion(@json($exc))'>Editar</button>
                            <button class="btn btn-sm btn-danger" onclick="desactivarRegistro('/admin/excepciones/{{ $exc->id }}', 'tablaExcepciones')">Desactivar</button>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="modal fade" id="modalExcepcion" tabindex="-1">
        <div class="modal-dialog">
            <form id="formExcepcion" class="modal-content" data-url="/admin/excepciones">
                <div class="modal-header">
                    <h5 class="modal-title">Excepción de Agenda</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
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
                        <label class="form-label">Turno</label>
                        <select name="turno_entrega_id" class="form-select" required>
                            @foreach($turnos as $tr)
                                <option value="{{ $tr->id }}">{{ $tr->nombre }}</option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Fecha</label>
                        <input type="date" name="fecha" class="form-control" required>
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Motivo</label>
                        <input type="text" name="motivo" class="form-control" required>
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="form-check">
                        <input type="hidden" name="activo" value="0">
                        <input type="checkbox" name="activo" value="1" class="form-check-input" id="excActivo" checked>
                        <label class="form-check-label" for="excActivo">Activo</label>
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
