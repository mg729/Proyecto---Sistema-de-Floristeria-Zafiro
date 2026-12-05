<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@yield('title', 'Panel · Floristería Zafiro')</title>

        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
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
                    <a class="navbar-brand text-white d-block mb-4" href="{{ route('inicio') }}">Zafiro <span class="fst-italic">Floristería</span></a>
                    <p class="small text-white-50 text-uppercase mb-2">{{ $esFlorista ? 'Panel del taller' : ($esRepartidor ? 'Panel de entregas' : 'Panel administrativo') }}</p>
                    @php
                        $rolNav = auth()->user()?->rolSlug();
                        $activo = fn (string $patron) => request()->routeIs($patron) ? 'active' : '';
                    @endphp
                    <div class="nav flex-column gap-1">
                        <a class="nav-link {{ $activo('panel.dashboard') }}" href="{{ route('panel.dashboard') }}">Dashboard</a>

                        @if ($rolNav === 'admin')
                            <p class="small text-white-50 text-uppercase mt-3 mb-1">Entregas y pagos</p>
                            <a class="nav-link {{ $activo('admin.zonas.*') }}" href="{{ route('admin.zonas.index') }}">Zonas y tarifas</a>
                            <a class="nav-link {{ $activo('admin.turnos.*') }}" href="{{ route('admin.turnos.index') }}">Turnos y cupos</a>
                            <a class="nav-link {{ $activo('admin.excepciones.*') }}" href="{{ route('admin.excepciones.index') }}">Excepciones</a>
                            <a class="nav-link {{ $activo('admin.metodos-pago.*') }}" href="{{ route('admin.metodos-pago.index') }}">Métodos de pago</a>

                            <p class="small text-white-50 text-uppercase mt-3 mb-1">Promociones</p>
                            <a class="nav-link {{ $activo('admin.cupones.*') }}" href="{{ route('admin.cupones.index') }}">Cupones</a>
                            <a class="nav-link {{ $activo('admin.promociones.*') }}" href="{{ route('admin.promociones.index') }}">Promociones</a>
                            <a class="nav-link {{ $activo('admin.plantillas.*') }}" href="{{ route('admin.plantillas.index') }}">Plantillas de tarjeta</a>

                            <p class="small text-white-50 text-uppercase mt-3 mb-1">Inventario</p>
                            <a class="nav-link {{ $activo('admin.insumos.*') }}" href="{{ route('admin.insumos.index') }}">Insumos</a>
                            <a class="nav-link {{ $activo('admin.inventario.*') }}" href="{{ route('admin.inventario.index') }}">Inventario por tienda</a>
                            <a class="nav-link {{ $activo('admin.unidades.*') }}" href="{{ route('admin.unidades.index') }}">Unidades</a>
                            <a class="nav-link {{ $activo('admin.categorias-insumo.*') }}" href="{{ route('admin.categorias-insumo.index') }}">Categorías</a>

                            <p class="small text-white-50 text-uppercase mt-3 mb-1">Administración</p>
                            <a class="nav-link {{ $activo('admin.empleados') }}" href="{{ route('admin.empleados') }}">Empleados</a>
                            <a class="nav-link {{ $activo('facturas.*') }}" href="{{ route('facturas.index') }}">Facturas</a>
                            <a class="nav-link {{ $activo('admin.configuracion-fiscal') }}" href="{{ route('admin.configuracion-fiscal') }}">Configuración fiscal</a>
                        @endif

                        @if (in_array($rolNav, ['admin', 'florista'], true))
                            <a class="nav-link {{ $activo('taller.*') }}" href="{{ route('taller.tablero') }}">Tablero del taller</a>
                        @endif
                        @if (in_array($rolNav, ['admin', 'repartidor'], true))
                            <a class="nav-link {{ $activo('repartidor.*') }}" href="{{ route('repartidor.panel') }}">Entregas</a>
                        @endif

                        <a class="nav-link mt-3" href="{{ route('inicio') }}">Ver tienda</a>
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
