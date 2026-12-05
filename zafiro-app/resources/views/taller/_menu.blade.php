{{-- I5 - Menú de las pantallas del taller según el rol. El panel lateral del I2 no las tiene. --}}
@php
    $rolMenu = auth()->user()?->rolSlug();

    $enlacesTaller = [
        ['ruta' => 'admin.insumos.index', 'activa' => 'admin.insumos.*', 'texto' => 'Insumos', 'roles' => ['admin']],
        ['ruta' => 'admin.inventario.index', 'activa' => 'admin.inventario.*', 'texto' => 'Inventario', 'roles' => ['admin']],
        ['ruta' => 'admin.categorias-insumo.index', 'activa' => 'admin.categorias-insumo.*', 'texto' => 'Categorías', 'roles' => ['admin']],
        ['ruta' => 'admin.unidades.index', 'activa' => 'admin.unidades.*', 'texto' => 'Unidades', 'roles' => ['admin']],
        ['ruta' => 'admin.compras.index', 'activa' => 'admin.compras.*', 'texto' => 'Compras', 'roles' => ['admin']],
        ['ruta' => 'admin.kardex.index', 'activa' => 'admin.kardex.*', 'texto' => 'Kardex', 'roles' => ['admin']],
        ['ruta' => 'taller.tablero', 'activa' => 'taller.*', 'texto' => 'Kanban', 'roles' => ['admin', 'florista']],
        ['ruta' => 'repartidor.panel', 'activa' => 'repartidor.*', 'texto' => 'Entregas', 'roles' => ['admin', 'repartidor']],
    ];
@endphp

<nav class="tl-menu" aria-label="Pantallas del taller">
    @foreach ($enlacesTaller as $enlace)
        @if (in_array($rolMenu, $enlace['roles'], true) && Route::has($enlace['ruta']))
            <a href="{{ route($enlace['ruta']) }}" class="{{ request()->routeIs($enlace['activa']) ? 'active' : '' }}">{{ $enlace['texto'] }}</a>
        @endif
    @endforeach
</nav>
