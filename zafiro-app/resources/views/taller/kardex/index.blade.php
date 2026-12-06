@extends('layouts.admin')

@section('title', 'Kardex · Floristería Zafiro')
@section('titulo', 'Kardex de inventario')
@section('subtitulo', 'Cada entrada por compra, consumo por receta y merma, lote por lote.')

@push('styles')
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/taller.css') }}" rel="stylesheet">
@endpush

@section('content')
<div class="tl-pagina">

    <div class="tl-acciones">
        <div class="d-flex flex-wrap gap-2">
            <input type="search" id="filtroBuscar" class="form-control w-auto" placeholder="Buscar insumo, lote, motivo o empleado" aria-label="Buscar insumo, lote, motivo o empleado">
            <select id="filtroTienda" class="form-select w-auto" aria-label="Sucursal">
                <option value="">Todas las sucursales</option>
                @foreach ($tiendas as $tienda)
                    <option value="{{ $tienda->id }}">{{ $tienda->nombre }}</option>
                @endforeach
            </select>
            <select id="filtroInsumo" class="form-select w-auto" aria-label="Insumo">
                <option value="">Todos los insumos</option>
                @foreach ($insumos as $insumo)
                    <option value="{{ $insumo->id }}">{{ $insumo->nombre }}</option>
                @endforeach
            </select>
            <select id="filtroTipo" class="form-select w-auto" aria-label="Tipo de movimiento">
                <option value="">Todos los movimientos</option>
                <option value="entrada_compra">Entrada por compra</option>
                <option value="consumo_armado">Consumo por receta</option>
                <option value="merma">Merma</option>
                <option value="ajuste_positivo">Ajuste positivo</option>
                <option value="ajuste_negativo">Ajuste negativo</option>
            </select>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Sucursal</th>
                        <th>Insumo</th>
                        <th>Lote</th>
                        <th>Movimiento</th>
                        <th class="text-end">Cantidad</th>
                        <th>Motivo</th>
                        <th>Empleado</th>
                    </tr>
                </thead>
                <tbody id="tablaKardex" data-url="{{ route('api.admin.kardex.index') }}">
                    <tr><td colspan="8" class="text-center py-4">Cargando…</td></tr>
                </tbody>
            </table>
        </div>
        <div class="card-footer d-flex justify-content-between align-items-center">
            <button type="button" class="btn btn-sm btn-suave" id="btnAnterior">Anterior</button>
            <span class="small" id="textoPagina"></span>
            <button type="button" class="btn btn-sm btn-suave" id="btnSiguiente">Siguiente</button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/taller/utilidades.js') }}"></script>
    <script src="{{ asset('js/taller/kardex.js') }}"></script>
@endpush
