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
                    <div class="nav flex-column gap-1">
                        <a class="nav-link active" href="{{ route('panel.dashboard') }}">Dashboard</a>
                        <a class="nav-link" href="{{ route('catalogo') }}">Arreglos</a>
                        @if (Route::has('insumos.index'))
                            <a class="nav-link" href="{{ route('insumos.index') }}">Insumos</a>
                        @endif
                        @if (Route::has('pedidos.index'))
                            <a class="nav-link" href="{{ route('pedidos.index') }}">Pedidos</a>
                        @endif
                        @if (Route::has('facturas.index'))
                            <a class="nav-link" href="{{ route('facturas.index') }}">Facturas</a>
                        @endif
                        <a class="nav-link" href="{{ route('inicio') }}">Ver tienda</a>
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
