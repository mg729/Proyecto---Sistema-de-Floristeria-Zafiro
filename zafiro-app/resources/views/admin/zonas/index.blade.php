<?php
@extends('layouts.app')

@section('content')
    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2>Zonas y Tarifas de Envío</h2>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalZona" onclick="abrirModalZona()">Nueva Zona</button>
        </div>

        <div id="alertaAgenda"></div>

        <div class="table-responsive">
            <table class="table table-bordered align-middle" id="tablaZonas">
                <thead>
                <tr>
                    <th>Nombre</th>
                    <th>Municipio</th>
                    <th>Tarifas</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
                </thead>
                <tbody>
                @foreach($zonas as $zona)
                    <tr data-id="{{ $zona->id }}">
                        <td>{{ $zona->nombre }}</td>
                        <td>{{ $zona->municipio->nombre ?? '-' }}</td>
                        <td>
                            @foreach($zona->tarifas as $t)
                                <span class="badge bg-secondary">{{ $t->tienda->codigo ?? '' }}: L {{ number_format($t->costo_envio, 2) }}</span>
                            @endforeach
                        </td>
                        <td>{{ $zona->activo ? 'Activa' : 'Inactiva' }}</td>
                        <td>
                            <button class="btn btn-sm btn-warning" onclick='editarZona(@json($zona))'>Editar</button>
                            <button class="btn btn-sm btn-danger" onclick="desactivarRegistro('/admin/zonas/{{ $zona->id }}', 'tablaZonas')">Desactivar</button>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="modal fade" id="modalZona" tabindex="-1">
        <div class="modal-dialog">
            <form id="formZona" class="modal-content" data-url="/admin/zonas">
                <div class="modal-header">
                    <h5 class="modal-title">Zona</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nombre</label>
                        <input type="text" name="nombre" class="form-control" required>
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Municipio</label>
                        <select name="municipio_id" class="form-select" required>
                            @foreach($municipios as $m)
                                <option value="{{ $m->id }}">{{ $m->nombre }}</option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback"></div>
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
                        <label class="form-label">Costo de envío (L)</label>
                        <input type="number" step="0.01" min="0" name="costo_envio" class="form-control" required>
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="form-check">
                        <input type="hidden" name="activo" value="0">
                        <input type="checkbox" name="activo" value="1" class="form-check-input" id="zonaActivo" checked>
                        <label class="form-check-label" for="zonaActivo">Activo</label>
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
