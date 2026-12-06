@extends('layouts.admin')

@section('title', 'Dashboard · Floristería Zafiro')

@section('titulo', 'Resumen del negocio')
@section('subtitulo', 'Datos desde la base de datos · ' . ($tiendaSeleccionada?->nombre ?? 'Todas las tiendas') . ' · ' . now()->format('d/m/Y H:i'))

@section('content')
    <div class="d-flex flex-wrap justify-content-end mb-3">
        <form method="GET" action="{{ route('panel.dashboard') }}" class="d-flex align-items-center gap-2">
            <label for="tienda" class="text-muted small mb-0">Filtrar por tienda</label>
            <select id="tienda" name="tienda" class="form-select form-select-sm" style="min-width: 14rem;" onchange="this.form.submit()">
                <option value="">Todas las tiendas</option>
                @foreach ($tiendas as $tienda)
                    <option value="{{ $tienda->id }}" @selected($tiendaSeleccionada?->id === $tienda->id)>{{ $tienda->nombre }}</option>
                @endforeach
            </select>
            @if ($tiendaSeleccionada)
                <a class="btn btn-outline-secondary btn-sm" href="{{ route('panel.dashboard') }}">Limpiar</a>
            @endif
        </form>
    </div>

    <div class="row g-4 mt-1">
        <div class="col-sm-6 col-xl-3">
            <div class="card zf-tarjeta zf-kpi p-3 h-100">
                <span class="text-muted small">Ventas totales (facturas emitidas)</span>
                <div class="zf-kpi-valor mt-2">L {{ number_format($ventasTotales, 2, '.', ',') }}</div>
                <span class="text-muted small mt-2">
                    {{ number_format($cantidadFacturas) }} {{ $cantidadFacturas === 1 ? 'factura emitida' : 'facturas emitidas' }}
                </span>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card zf-tarjeta zf-kpi p-3 h-100">
                <span class="text-muted small">Pedidos del mes</span>
                <div class="zf-kpi-valor mt-2">{{ number_format($pedidosMes) }}</div>
                <span class="text-muted small mt-2">Registrados este mes</span>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card zf-tarjeta zf-kpi p-3 h-100">
                <span class="text-muted small">Entregas puntuales</span>
                <div class="zf-kpi-valor mt-2">{{ $efectividadEntrega === null ? '—' : $efectividadEntrega . '%' }}</div>
                <span class="text-muted small mt-2">
                    @if ($totalEntregasCompletadas > 0)
                        {{ number_format($entregasPuntuales) }} de {{ number_format($totalEntregasCompletadas) }} entregas completadas
                    @else
                        Sin entregas completadas
                    @endif
                </span>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card zf-tarjeta zf-kpi p-3 h-100">
                <span class="text-muted small">Insumos con stock bajo</span>
                <div class="zf-kpi-valor mt-2">{{ number_format($insumosStockBajo) }}</div>
                <span class="text-muted small mt-2">
                    {{ number_format($alertasStockBajo) }} {{ $alertasStockBajo === 1 ? 'alerta por tienda' : 'alertas por tienda' }}
                </span>
            </div>
        </div>
    </div>

    <div class="row g-4 mt-1">
        <div class="col-xl-6">
            <x-tabla-admin titulo="Ocasiones más pedidas" :cabeceras="['Ocasión', 'Pedidos']">
                @forelse ($ocasionesTop as $ocasion)
                    <tr>
                        <td>{{ $ocasion->nombre }}</td>
                        <td>{{ number_format((float) $ocasion->pedidos) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="2" class="text-center text-muted py-4">Sin pedidos registrados.</td>
                    </tr>
                @endforelse
            </x-tabla-admin>
        </div>
        <div class="col-xl-6">
            <x-tabla-admin titulo="Flores más populares" :cabeceras="['Flor', 'Unidades']">
                @forelse ($floresPopulares as $flor)
                    <tr>
                        <td>{{ $flor->nombre }}</td>
                        <td>{{ number_format((float) $flor->unidades, 0, '.', ',') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="2" class="text-center text-muted py-4">Sin consumos de flores registrados.</td>
                    </tr>
                @endforelse
            </x-tabla-admin>
        </div>
    </div>

    <div class="row g-4 mt-1">
        <div class="col-xl-7">
            <x-tabla-admin titulo="Alertas de stock bajo" :cabeceras="['Insumo', 'Tienda', 'Stock', 'Mínimo', 'Estado']">
                @forelse ($stockBajo as $alerta)
                    <tr>
                        <td>{{ $alerta->nombre }}</td>
                        <td>{{ $alerta->tienda }}</td>
                        <td>{{ number_format((float) $alerta->stock_actual, 2, '.', ',') }}</td>
                        <td>{{ number_format((float) $alerta->stock_minimo, 2, '.', ',') }}</td>
                        <td><x-estado-pedido estado="reponer" /></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">No hay insumos por debajo del stock mínimo.</td>
                    </tr>
                @endforelse
            </x-tabla-admin>
        </div>
        <div class="col-xl-5">
            <div class="card zf-tarjeta p-4 h-100">
                <h2 class="h5">Efectividad de entrega</h2>
                <div class="d-flex align-items-center gap-4">
                    <span class="zf-kpi-valor">{{ $efectividadEntrega === null ? '—' : $efectividadEntrega . '%' }}</span>
                    <p class="text-muted mb-0">
                        @if ($totalEntregasCompletadas > 0)
                            De las {{ number_format($totalEntregasCompletadas) }} entregas completadas,
                            {{ number_format($entregasPuntuales) }} llegaron dentro del turno elegido.
                        @else
                            Aún no hay entregas completadas para calcular la puntualidad.
                        @endif
                    </p>
                </div>
                <button class="btn zf-boton-secundario btn-sm mt-4" type="button" data-bs-toggle="modal" data-bs-target="#zfModalDetalleEntrega">
                    Ver detalle
                </button>
            </div>
        </div>
    </div>

    <div class="mt-4">
        <x-tabla-admin titulo="Pedidos recientes" :cabeceras="['Código', 'Cliente', 'Entrega', 'Estado']">
            @forelse ($pedidosRecientes as $pedido)
                <tr>
                    <td>{{ $pedido->codigo }}</td>
                    <td>
                        {{ trim(($pedido->cliente?->user?->nombre ?? '') . ' ' . ($pedido->cliente?->user?->apellido ?? '')) ?: 'Cliente no disponible' }}
                    </td>
                    <td>
                        @if ($pedido->entrega)
                            {{ $pedido->entrega->fecha_entrega?->format('d/m/Y') }}
                            <span class="text-muted">{{ $pedido->entrega->turno?->nombre }}</span>
                        @else
                            <span class="text-muted">Sin entrega</span>
                        @endif
                    </td>
                    <td>
                        <x-estado-pedido
                            :estado="$pedido->estado?->slug ?? 'pendiente'"
                            :etiqueta="$pedido->estado?->nombre"
                        />
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="text-center text-muted py-4">Sin pedidos registrados.</td>
                </tr>
            @endforelse
        </x-tabla-admin>
    </div>
@endsection

@section('modales')
    <x-modal id="zfModalDetalleEntrega" titulo="Detalle de entregas">
        @if ($totalEntregasCompletadas > 0)
            <p class="mb-0">
                {{ number_format($entregasPuntuales) }} de {{ number_format($totalEntregasCompletadas) }}
                entregas completadas llegaron dentro del turno elegido.
                @if ($totalEntregasCompletadas - $entregasPuntuales > 0)
                    Las {{ number_format($totalEntregasCompletadas - $entregasPuntuales) }} restantes se reportaron fuera de ventana.
                @else
                    Todas se entregaron dentro de la ventana programada.
                @endif
            </p>
        @else
            <p class="mb-0">Aún no hay entregas completadas registradas.</p>
        @endif
        <x-slot:pie>
            <button class="btn btn-secondary" type="button" data-bs-dismiss="modal">Cerrar</button>
        </x-slot:pie>
    </x-modal>
@endsection
