<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="description" content="Floristería Zafiro: arreglos florales hechos a mano, entregados con cariño.">

        <title>@yield('title', 'Floristería Zafiro')</title>

        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
        <link href="{{ asset('css/zafiro.css') }}" rel="stylesheet">
        @stack('styles')
    </head>
    <body>
        @php
            $usuarioAutenticado = auth()->user();
            $rolActivo = $usuarioAutenticado?->empleado?->rol?->slug ?? ($usuarioAutenticado ? 'cliente' : 'invitado');
            $esPersonalTienda = in_array($rolActivo, ['admin', 'administrador', 'florista', 'repartidor'], true);
            $rutaPanel = match ($rolActivo) {
                'florista' => 'taller.tablero',
                'repartidor' => 'repartidor.panel',
                default => 'panel.dashboard',
            };
        @endphp

        <nav class="navbar navbar-expand-lg zf-navbar sticky-top">
            <div class="container">
                <a class="navbar-brand d-inline-flex align-items-center gap-2" href="{{ route('inicio') }}">
                    <svg class="marca-gema" viewBox="0 0 40 40" aria-hidden="true">
                        <path d="M8 14 L14 6 H26 L32 14 L20 34 Z" fill="#C4455A" />
                        <path d="M8 14 H32 L20 34 Z" fill="#A83648" />
                        <path d="M14 6 L20 14 L26 6 Z" fill="#F8CDD4" />
                    </svg>
                    <span>Zafiro <span class="fst-italic">Floristería</span></span>
                </a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#zfNavbarPublico" aria-controls="zfNavbarPublico" aria-expanded="false" aria-label="Alternar navegación">
                    <span class="navbar-toggler-icon"></span>
                </button>

                <div class="collapse navbar-collapse" id="zfNavbarPublico">
                    <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-3">
                        <li class="nav-item"><a class="nav-link" href="{{ route('catalogo') }}">Catalogo</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('creador') }}">Creador</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('inicio') }}#visitanos">Visítanos</a></li>

                        @guest
                            @if (Route::has('login'))
                                <li class="nav-item"><a class="nav-link" href="{{ route('login') }}">Ingresar</a></li>
                            @endif
                        @else
                            @if ($esPersonalTienda)
                                <li class="nav-item"><a class="nav-link" href="{{ route($rutaPanel) }}">Panel</a></li>
                            @endif
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                    {{ $usuarioAutenticado?->nombre ?? $usuarioAutenticado?->name ?? $usuarioAutenticado?->email }}
                                </a>
                                <ul class="dropdown-menu dropdown-menu-end zf-dropdown-usuario">
                                    @if (Route::has('cuenta.perfil') && $usuarioAutenticado?->cliente)
                                        <li><a class="dropdown-item" href="{{ route('cuenta.perfil') }}">Perfil</a></li>
                                        @if (Route::has('cuenta.pedidos'))
                                            <li><a class="dropdown-item" href="{{ route('cuenta.pedidos') }}">Mis pedidos</a></li>
                                        @endif
                                        <li><hr class="dropdown-divider"></li>
                                    @endif
                                    <li>
                                        <form method="POST" action="{{ route('logout') }}" class="m-0">
                                            @csrf
                                            <button type="submit" class="dropdown-item text-danger">Cerrar sesión</button>
                                        </form>
                                    </li>
                                </ul>
                            </li>
                        @endguest

                        @if (Route::has('carrito'))
                            <li class="nav-item"><a class="btn zf-boton-carrito" href="{{ route('carrito') }}">Carrito</a></li>
                        @else
                            <li class="nav-item"><a class="btn zf-boton-carrito" href="{{ route('catalogo') }}">Carrito</a></li>
                        @endif
                    </ul>
                </div>
            </div>
        </nav>

        <x-jardin-lateral />

        <main>
            @yield('content')
        </main>

        <footer class="zf-seccion--oliva py-5 mt-5">
            <div class="container">
                <div class="row gy-4">
                    <div class="col-md-4">
                        <h5 class="text-white">Floristería Zafiro</h5>
                        <p class="mb-0">Arreglos para cada ocasión. Hecho a mano, entregado con cariño.</p>
                    </div>
                    <div class="col-md-4">
                        <h5 class="text-white">Explora</h5>
                        <ul class="list-unstyled mb-0">
                            <li><a class="link-light" href="{{ route('catalogo') }}">Catálogo floral</a></li>
                            <li><a class="link-light" href="{{ route('creador') }}">Creador 3D</a></li>
                            <li><a class="link-light" href="{{ route('inicio') }}#visitanos">Visítanos</a></li>
                        </ul>
                    </div>
                    <div class="col-md-4">
                        <h5 class="text-white">Atención</h5>
                        <p class="mb-0">Lunes a viernes 8:00 a. m. - 6:00 p. m.<br>Sábados 9:00 a. m. - 2:00 p. m.</p>
                    </div>
                </div>
                <hr class="border-light opacity-25 my-4">
                <p class="mb-0 small">© {{ now()->year }} Floristería Zafiro. Todos los derechos reservados.</p>
            </div>
        </footer>
        <x-carrito-offcanvas />
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
        <script src="{{ asset('js/zafiro.js') }}" defer></script>
        @stack('scripts')
    </body>
</html>