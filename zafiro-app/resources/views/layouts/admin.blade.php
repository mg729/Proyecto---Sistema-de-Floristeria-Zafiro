<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Panel · Floristería Zafiro')</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/zafiro.css') }}" rel="stylesheet">
    @stack('styles')
</head>

<body class="zf-panel">
    @php
    $usuarioAutenticado = auth()->user();
    $rolActivo = $usuarioAutenticado?->empleado?->rol?->slug ?? ($usuarioAutenticado ? 'cliente' : 'invitado');
    $esFlorista = in_array($rolActivo, ['florista'], true);
    $esRepartidor = in_array($rolActivo, ['repartidor'], true);
    $nombreMostrado = $usuarioAutenticado?->nombre ?? $usuarioAutenticado?->name ?? $usuarioAutenticado?->email ?? 'Invitado';
    @endphp

    <div class="container-fluid">
        <div class="row min-vh-100">
            <aside class="col-lg-2 col-xl-2 zf-barra-lateral p-3">
                <a class="navbar-brand text-white d-inline-flex align-items-center gap-2 mb-4" href="{{ route('inicio') }}">
                    <svg class="marca-gema" viewBox="0 0 40 40" aria-hidden="true">
                        <path d="M8 14 L14 6 H26 L32 14 L20 34 Z" fill="#C4455A" />
                        <path d="M8 14 H32 L20 34 Z" fill="#A83648" />
                        <path d="M14 6 L20 14 L26 6 Z" fill="#F8CDD4" />
                    </svg>
                    <span>Zafiro <span class="fst-italic">Floristería</span></span>
                </a>
                <p class="small text-white-50 text-uppercase mb-2">{{ $esFlorista ? 'Panel del taller' : ($esRepartidor ? 'Panel de entregas' : 'Panel administrativo') }}</p>
                @php
                $rolNav = auth()->user()?->rolSlug();
                $activo = fn (string $patron) => request()->routeIs($patron) ? 'active' : '';
                @endphp
                <div class="nav flex-column gap-1">
                    <a class="nav-link {{ $activo('panel.dashboard') }}" href="{{ route('panel.dashboard') }}"><i class="bi bi-speedometer2"></i><span>Dashboard</span></a>

                        @if ($rolNav === 'admin')
                            <p class="small text-white-50 text-uppercase mt-3 mb-1">Catálogo</p>
                            <a class="nav-link {{ $activo('admin.ocasiones.*') }}" href="{{ route('admin.ocasiones.index') }}"><i class="bi bi-calendar-heart"></i><span>Ocasiones</span></a>
                            <a class="nav-link {{ $activo('admin.formatos-arreglo.*') }}" href="{{ route('admin.formatos-arreglo.index') }}"><i class="bi bi-box-seam"></i><span>Formatos</span></a>
                            <a class="nav-link {{ $activo('admin.tamanos.*') }}" href="{{ route('admin.tamanos.index') }}"><i class="bi bi-arrows-angle-expand"></i><span>Tamaños</span></a>
                            <a class="nav-link {{ $activo('admin.arreglos.*') }}" href="{{ route('admin.arreglos.index') }}"><i class="bi bi-flower1"></i><span>Arreglos</span></a>

                            <p class="small text-white-50 text-uppercase mt-3 mb-1">Entregas y pagos</p>
                            <a class="nav-link {{ $activo('admin.zonas.*') }}" href="{{ route('admin.zonas.index') }}"><i class="bi bi-geo-alt"></i><span>Zonas y tarifas</span></a>
                            <a class="nav-link {{ $activo('admin.turnos.*') }}" href="{{ route('admin.turnos.index') }}"><i class="bi bi-clock"></i><span>Turnos y cupos</span></a>
                            <a class="nav-link {{ $activo('admin.excepciones.*') }}" href="{{ route('admin.excepciones.index') }}"><i class="bi bi-calendar-x"></i><span>Excepciones</span></a>
                            <a class="nav-link {{ $activo('admin.metodos-pago.*') }}" href="{{ route('admin.metodos-pago.index') }}"><i class="bi bi-credit-card"></i><span>Métodos de pago</span></a>

                            <p class="small text-white-50 text-uppercase mt-3 mb-1">Promociones</p>
                            <a class="nav-link {{ $activo('admin.cupones.*') }}" href="{{ route('admin.cupones.index') }}"><i class="bi bi-ticket-perforated"></i><span>Cupones</span></a>
                            <a class="nav-link {{ $activo('admin.promociones.*') }}" href="{{ route('admin.promociones.index') }}"><i class="bi bi-percent"></i><span>Promociones</span></a>
                            <a class="nav-link {{ $activo('admin.plantillas.*') }}" href="{{ route('admin.plantillas.index') }}"><i class="bi bi-postcard"></i><span>Plantillas de tarjeta</span></a>
                    @if ($rolNav === 'admin')
                    <p class="small text-white-50 text-uppercase mt-3 mb-1">Entregas y pagos</p>
                    <a class="nav-link {{ $activo('admin.zonas.*') }}" href="{{ route('admin.zonas.index') }}"><i class="bi bi-geo-alt"></i><span>Zonas y tarifas</span></a>
                    <a class="nav-link {{ $activo('admin.turnos.*') }}" href="{{ route('admin.turnos.index') }}"><i class="bi bi-clock"></i><span>Turnos y cupos</span></a>
                    <a class="nav-link {{ $activo('admin.excepciones.*') }}" href="{{ route('admin.excepciones.index') }}"><i class="bi bi-calendar-x"></i><span>Excepciones</span></a>
                    <a class="nav-link {{ $activo('admin.metodos-pago.*') }}" href="{{ route('admin.metodos-pago.index') }}"><i class="bi bi-credit-card"></i><span>Métodos de pago</span></a>
                        <a class="nav-link {{ $activo('admin.pedidos.*') }}" href="{{ route('admin.pedidos.index') }}"><i class="bi bi-bag-x"></i><span>Pedidos por cobrar</span></a>

                    <p class="small text-white-50 text-uppercase mt-3 mb-1">Promociones</p>
                    <a class="nav-link {{ $activo('admin.cupones.*') }}" href="{{ route('admin.cupones.index') }}"><i class="bi bi-ticket-perforated"></i><span>Cupones</span></a>
                    <a class="nav-link {{ $activo('admin.promociones.*') }}" href="{{ route('admin.promociones.index') }}"><i class="bi bi-percent"></i><span>Promociones</span></a>
                    <a class="nav-link {{ $activo('admin.plantillas.*') }}" href="{{ route('admin.plantillas.index') }}"><i class="bi bi-postcard"></i><span>Plantillas de tarjeta</span></a>

                    <p class="small text-white-50 text-uppercase mt-3 mb-1">Inventario</p>
                    <a class="nav-link {{ $activo('admin.insumos.*') }}" href="{{ route('admin.insumos.index') }}"><i class="bi bi-box-seam"></i><span>Insumos</span></a>
                    <a class="nav-link {{ $activo('admin.inventario.*') }}" href="{{ route('admin.inventario.index') }}"><i class="bi bi-shop"></i><span>Inventario por tienda</span></a>
                    <a class="nav-link {{ $activo('admin.proveedores.*') }}" href="{{ route('admin.proveedores.index') }}"><i class="bi bi-truck"></i><span>Proveedores</span></a>
                    <a class="nav-link {{ $activo('admin.unidades.*') }}" href="{{ route('admin.unidades.index') }}"><i class="bi bi-rulers"></i><span>Unidades</span></a>
                    <a class="nav-link {{ $activo('admin.categorias-insumo.*') }}" href="{{ route('admin.categorias-insumo.index') }}"><i class="bi bi-tags"></i><span>Categorías</span></a>
                    <a class="nav-link {{ $activo('admin.compras.*') }}" href="{{ route('admin.compras.index') }}"><i class="bi bi-cart-check"></i><span>Compras de insumos</span></a>
                    <a class="nav-link {{ $activo('admin.kardex.*') }}" href="{{ route('admin.kardex.index') }}"><i class="bi bi-journal-text"></i><span>Kardex</span></a>
                    <p class="small text-white-50 text-uppercase mt-3 mb-1">Administración</p>
                    <a class="nav-link {{ $activo('admin.clientes') }}" href="{{ route('admin.clientes') }}"><i class="bi bi-person-hearts"></i><span>Clientes</span></a>
                    <a class="nav-link {{ $activo('admin.empleados') }}" href="{{ route('admin.empleados') }}"><i class="bi bi-people"></i><span>Empleados</span></a>
                    <a class="nav-link {{ $activo('facturas.*') }}" href="{{ route('facturas.index') }}"><i class="bi bi-receipt"></i><span>Facturas</span></a>
                    <a class="nav-link {{ $activo('admin.configuracion-fiscal') }}" href="{{ route('admin.configuracion-fiscal') }}"><i class="bi bi-gear"></i><span>Configuración fiscal</span></a>
                    @endif

                    @if (in_array($rolNav, ['admin', 'florista'], true))
                    <a class="nav-link {{ $activo('taller.*') }}" href="{{ route('taller.tablero') }}"><i class="bi bi-kanban"></i><span>Tablero del taller</span></a>
                    @endif
                    @if (in_array($rolNav, ['admin', 'repartidor'], true))
                    <a class="nav-link {{ $activo('repartidor.*') }}" href="{{ route('repartidor.panel') }}"><i class="bi bi-truck"></i><span>Entregas</span></a>
                    @endif

                    <a class="nav-link mt-3" href="{{ route('inicio') }}"><i class="bi bi-shop-window"></i><span>Ver tienda</span></a>
                </div>
            </aside>

            <div class="col-lg-10 col-xl-10 px-4 px-lg-5 py-4">
                <header class="d-flex flex-wrap justify-content-between align-items-center gap-3 pb-3 mb-4 border-bottom">
                    <div>
                        <h1 class="h3 mb-0">@yield('titulo', 'Resumen del negocio')</h1>
                        <span class="text-muted small">@yield('subtitulo', now()->translatedFormat('F Y'))</span>
                    </div>
                    <div class="d-flex align-items-center gap-3">
                        <span class="badge rounded-pill zf-badge-estado zf-badge-estado--pendiente">{{ $rolActivo }}</span>
                        <span class="fw-semibold">{{ $nombreMostrado }}</span>
                        @if (Route::has('logout'))
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="btn btn-outline-danger btn-sm" type="submit">Cerrar sesión</button>
                        </form>
                        @endif
                    </div>
                </header>

                @yield('content')
            </div>
        </div>
    </div>

    @yield('modales')

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="{{ asset('js/zafiro.js') }}" defer></script>
    @stack('scripts')
</body>

</html>
