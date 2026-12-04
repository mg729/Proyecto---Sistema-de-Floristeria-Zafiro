@extends('taller.layout-temporal')

@section('titulo', 'Tablero de preparación')

@section('contenido')
@php
    // Datos de ejemplo. En el Avance 3 vienen de pedido_items (arreglos) y de pedidos (ruta y entrega).
    // El florista solo verá sus arreglos; el administrador ve todo.
    $columnas = [
        'pendiente' => 'Pendiente',
        'en_armado' => 'En Armado',
        'listo' => 'Listo',
        'en_ruta' => 'En Ruta',
        'entregado' => 'Entregado',
    ];

    $tarjetas = [
        ['estado' => 'pendiente', 'pedido' => 'PED-000046', 'cliente' => 'Ana Martínez', 'entrega' => '18 nov, Mañana', 'descripcion' => '2 Ramo Rosas Rojas Premium', 'florista' => 'Ana López', 'pago' => null],
        ['estado' => 'pendiente', 'pedido' => 'PED-000047', 'cliente' => 'Luis Pineda', 'entrega' => '18 nov, Tarde', 'descripcion' => 'Personalizado: canasta y girasoles', 'florista' => null, 'pago' => null],
        ['estado' => 'en_armado', 'pedido' => 'PED-000044', 'cliente' => 'Carla Rivera', 'entrega' => '17 nov, Tarde', 'descripcion' => 'Caja sombrerera Bodas Deluxe', 'florista' => 'Luis Mejía', 'pago' => null],
        ['estado' => 'en_armado', 'pedido' => 'PED-000043', 'cliente' => 'Jorge Soto', 'entrega' => '17 nov, Mañana', 'descripcion' => 'Personalizado: jarrón y lirios', 'florista' => 'Ana López', 'pago' => null],
        ['estado' => 'listo', 'pedido' => 'PED-000042', 'cliente' => 'Marta Cruz', 'entrega' => '17 nov, Mañana', 'descripcion' => 'Centro de mesa Estándar', 'florista' => 'Ana López', 'pago' => 'Esperando pago'],
        ['estado' => 'en_ruta', 'pedido' => 'PED-000041', 'cliente' => 'Pedro Mejía', 'entrega' => '16 nov, Mañana', 'descripcion' => 'Ramo Cumpleaños Premium', 'florista' => 'Luis Mejía', 'pago' => 'Pagado'],
        ['estado' => 'entregado', 'pedido' => 'PED-000040', 'cliente' => 'Elena Flores', 'entrega' => '15 nov, Tarde', 'descripcion' => 'Arreglo Aniversario Deluxe', 'florista' => 'Ana López', 'pago' => 'Pagado'],
    ];
@endphp

<div class="zf-titulo">
    <div>
        <h1>Tablero de preparación</h1>
        <p>Mueve cada arreglo por las etapas del taller.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <input type="date" class="form-control w-auto" aria-label="Fecha de entrega">
        <select class="form-select w-auto" aria-label="Florista">
            <option value="">Todos los floristas</option>
            <option>Ana López</option>
            <option>Luis Mejía</option>
        </select>
    </div>
</div>

<div class="zf-tablero">
    @foreach ($columnas as $clave => $titulo)
        @php
            $deLaColumna = array_filter($tarjetas, fn ($t) => $t['estado'] === $clave);
        @endphp
        <section class="zf-columna">
            <h2>{{ $titulo }} <span class="zf-contador">{{ count($deLaColumna) }}</span></h2>

            @forelse ($deLaColumna as $tarjeta)
                <article class="zf-tarjeta">
                    <div class="d-flex gap-2 align-items-center">
                        <div class="zf-foto">Foto</div>
                        <div>
                            <h3>{{ $tarjeta['pedido'] }}</h3>
                            <p>{{ $tarjeta['cliente'] }}</p>
                        </div>
                    </div>

                    <span class="zf-chip">{{ $tarjeta['entrega'] }}</span>
                    @if ($tarjeta['pago'])
                        <span class="zf-chip {{ $tarjeta['pago'] === 'Pagado' ? 'zf-chip-verde' : 'zf-chip-amarillo' }}">{{ $tarjeta['pago'] }}</span>
                    @endif

                    <p class="zf-descripcion">{{ $tarjeta['descripcion'] }}</p>
                    <p class="small">
                        <i class="bi bi-person"></i> {{ $tarjeta['florista'] ?? 'Sin florista asignado' }}
                    </p>

                    <div class="d-flex flex-wrap gap-2 mt-2">
                        @if ($tarjeta['estado'] === 'pendiente')
                            @if ($tarjeta['florista'])
                                <button class="btn btn-sm btn-primary">Pasar a En Armado</button>
                            @else
                                <button class="btn btn-sm btn-primary"><i class="bi bi-person-plus"></i> Asignar florista</button>
                            @endif
                        @elseif ($tarjeta['estado'] === 'en_armado')
                            <button class="btn btn-sm btn-primary">Marcar Listo</button>
                        @elseif ($tarjeta['estado'] === 'entregado')
                            <span class="small fw-bold align-self-center">Entregado a tiempo</span>
                        @endif
                        <button class="btn btn-sm btn-suave">Ver receta</button>
                    </div>
                </article>
            @empty
                <p class="small text-center py-3">Sin arreglos en esta etapa.</p>
            @endforelse
        </section>
    @endforeach
</div>

<p class="small mt-3 mb-0">
    <i class="bi bi-info-circle"></i>
    Un pedido listo sale a ruta solo después de pagado. Eso lo marca el repartidor en su panel.
</p>
@endsection
