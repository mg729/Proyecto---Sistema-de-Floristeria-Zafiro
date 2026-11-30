@extends('taller.layout-temporal')

@section('titulo', 'Inventario')

@section('contenido')
@php
    // Datos de ejemplo. Despues se borra este bloque y los datos llegan de inventario_tienda y lotes_insumo.
    $existencias = [
        ['insumo' => 'Rosa roja', 'unidad' => 'tallo', 'actual' => 8, 'minimo' => 20, 'ubicacion' => 'Cámara fría 1'],
        ['insumo' => 'Girasol', 'unidad' => 'tallo', 'actual' => 26, 'minimo' => 20, 'ubicacion' => 'Cámara fría 1'],
        ['insumo' => 'Eucalipto', 'unidad' => 'rama', 'actual' => 60, 'minimo' => 15, 'ubicacion' => 'Cámara fría 2'],
        ['insumo' => 'Canasta de mimbre', 'unidad' => 'und', 'actual' => 3, 'minimo' => 5, 'ubicacion' => 'Bodega'],
        ['insumo' => 'Jarrón de vidrio', 'unidad' => 'und', 'actual' => 12, 'minimo' => 5, 'ubicacion' => 'Bodega'],
    ];
    $lotesPorVencer = [
        ['codigo' => 'L-TGU01-FLR-ROS-ROJ-01', 'insumo' => 'Rosa roja', 'disponible' => 8, 'vence' => now()->addDays(2)->format('d/m/Y'), 'dias' => 2],
        ['codigo' => 'L-TGU01-FLR-GIR-AMA-01', 'insumo' => 'Girasol', 'disponible' => 6, 'vence' => now()->addDays(3)->format('d/m/Y'), 'dias' => 3],
    ];

    // Semáforo: rojo si está bajo el mínimo, amarillo si no pasa del 150 % del mínimo, verde en otro caso
    $semaforo = function ($fila) {
        if ($fila['actual'] < $fila['minimo']) {
            return ['zf-chip-rojo', 'Bajo el mínimo'];
        }
        if ($fila['actual'] <= $fila['minimo'] * 1.5) {
            return ['zf-chip-amarillo', 'Cerca del mínimo'];
        }
        return ['zf-chip-verde', 'Suficiente'];
    };

    $bajoMinimo = count(array_filter($existencias, fn ($f) => $f['actual'] < $f['minimo']));
@endphp

<div class="zf-titulo">
    <div>
        <h1>Inventario por sucursal</h1>
        <p>Existencia actual de cada insumo contra su mínimo.</p>
    </div>
    <select class="form-select w-auto" aria-label="Sucursal">
        <option>Tienda Tegucigalpa (TGU01)</option>
        <option>Tienda San Pedro Sula (SPS01)</option>
    </select>
</div>

<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3">
        <div class="zf-kpi"><small>Insumos en inventario</small><b>{{ count($existencias) }}</b></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="zf-kpi"><small>Bajo el mínimo</small><b>{{ $bajoMinimo }}</b></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="zf-kpi"><small>Lotes por vencer (3 días)</small><b>{{ count($lotesPorVencer) }}</b></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="zf-kpi"><small>Sucursal</small><b>TGU01</b></div>
    </div>
</div>

<div class="row g-3">
    <div class="col-12 col-xl-8">
        <div class="card h-100">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h2>Existencia actual</h2>
                <span class="small d-flex flex-wrap gap-1">
                    <span class="zf-chip zf-chip-rojo">Bajo el mínimo</span>
                    <span class="zf-chip zf-chip-amarillo">Cerca del mínimo</span>
                    <span class="zf-chip zf-chip-verde">Suficiente</span>
                </span>
            </div>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>Insumo</th>
                            <th class="text-end">Existencia</th>
                            <th class="text-end">Mínimo</th>
                            <th>Estado</th>
                            <th>Ubicación</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($existencias as $fila)
                            @php [$clase, $texto] = $semaforo($fila); @endphp
                            <tr>
                                <td>{{ $fila['insumo'] }}</td>
                                <td class="text-end">{{ $fila['actual'] }} {{ $fila['unidad'] }}</td>
                                <td class="text-end">{{ $fila['minimo'] }}</td>
                                <td><span class="zf-chip {{ $clase }}">{{ $texto }}</span></td>
                                <td>{{ $fila['ubicacion'] }}</td>
                            </tr>
                        @endforeach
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
            <ul class="list-group list-group-flush">
                @forelse ($lotesPorVencer as $lote)
                    <li class="list-group-item bg-transparent">
                        <div class="d-flex justify-content-between align-items-center">
                            <strong>{{ $lote['insumo'] }}</strong>
                            <span class="zf-chip zf-chip-amarillo">{{ $lote['dias'] }} días</span>
                        </div>
                        <div class="small">
                            {{ $lote['codigo'] }} · {{ $lote['disponible'] }} disponibles · vence {{ $lote['vence'] }}
                        </div>
                    </li>
                @empty
                    <li class="list-group-item bg-transparent">No hay lotes por vencer.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
@endsection
