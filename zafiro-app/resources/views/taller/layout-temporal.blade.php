<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('titulo', 'Taller') · Floristería Zafiro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:wght@600&family=Nunito+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        /* Paleta de Floristería Zafiro */
        :root {
            --zf-fondo: #FFF8F6;        /* blanco hueso: fondo general */
            --zf-rosa-suave: #F8CDD4;   /* cinta, encabezados de columna, bordes */
            --zf-verde: #385A30;        /* texto y botones */
            --zf-rosa-antiguo: #C4455A; /* acento en titulares */
            --zf-gris-rosado: #F6E8EC;  /* chips y filas resaltadas */
            --zf-blanco: #FFFFFF;       /* tarjetas */
        }

        body {
            background: var(--zf-fondo);
            color: var(--zf-verde);
            font-family: 'Nunito Sans', sans-serif;
            font-size: 15px;
        }

        h1, h2, h3, .zf-marca {
            font-family: 'Fraunces', serif;
            font-weight: 600;
        }

        h1 { color: var(--zf-rosa-antiguo); }
        h2, h3 { color: var(--zf-verde); }

        /* Barra superior */
        .zf-top {
            background: var(--zf-blanco);
            border-bottom: 1px solid var(--zf-rosa-suave);
            padding: 14px 48px;
        }

        .zf-marca {
            font-size: 24px;
            color: var(--zf-verde);
            text-decoration: none;
        }

        .zf-marca:hover { color: var(--zf-verde); }

        .zf-top .nav-link {
            color: var(--zf-verde);
            font-weight: 600;
            padding: 10px 12px;
        }

        .zf-top .nav-link:hover { color: var(--zf-rosa-antiguo); }

        .zf-top .nav-link.active {
            color: var(--zf-rosa-antiguo);
            box-shadow: inset 0 -3px 0 var(--zf-rosa-antiguo);
        }

        /* Contenido */
        .zf-contenido { padding: 28px 48px 40px; }

        .zf-titulo {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: flex-end;
            gap: 12px;
            margin-bottom: 20px;
        }

        .zf-titulo h1 { font-size: 34px; margin: 0 0 4px; }
        .zf-titulo p { margin: 0; }

        @media (max-width: 767.98px) {
            .zf-top { padding: 12px 16px; }
            .zf-contenido { padding: 16px; }
            .zf-titulo h1 { font-size: 26px; }
        }

        /* Botones en forma de píldora */
        .btn {
            border-radius: 26px;
            font-weight: 700;
            min-height: 44px;
            padding: 10px 22px;
        }

        .btn-sm {
            min-height: 36px;
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 13px;
        }

        .btn-primary {
            --bs-btn-color: var(--zf-fondo);
            --bs-btn-bg: var(--zf-verde);
            --bs-btn-border-color: var(--zf-verde);
            --bs-btn-hover-color: var(--zf-fondo);
            --bs-btn-hover-bg: #2B4625;
            --bs-btn-hover-border-color: #2B4625;
            --bs-btn-active-bg: #2B4625;
            --bs-btn-active-border-color: #2B4625;
            --bs-btn-disabled-bg: var(--zf-verde);
            --bs-btn-disabled-border-color: var(--zf-verde);
        }

        .btn-outline-primary {
            --bs-btn-color: var(--zf-verde);
            --bs-btn-border-color: var(--zf-verde);
            --bs-btn-hover-color: var(--zf-fondo);
            --bs-btn-hover-bg: var(--zf-verde);
            --bs-btn-hover-border-color: var(--zf-verde);
            --bs-btn-active-bg: var(--zf-verde);
            border-width: 2px;
        }

        /* Botón secundario suave (borde rosa), como "Ver receta" */
        .btn-suave {
            --bs-btn-color: var(--zf-verde);
            --bs-btn-border-color: var(--zf-rosa-suave);
            --bs-btn-hover-color: var(--zf-verde);
            --bs-btn-hover-bg: var(--zf-rosa-suave);
            --bs-btn-hover-border-color: var(--zf-rosa-suave);
            --bs-btn-active-bg: var(--zf-rosa-suave);
            border-width: 2px;
            background: transparent;
        }

        /* Tarjetas blancas sin borde */
        .card {
            border: 0;
            border-radius: 12px;
            background: var(--zf-blanco);
        }

        .card-header {
            background: transparent;
            border-bottom: 1px solid var(--zf-rosa-suave);
            padding: 16px 20px;
        }

        .card-header h2 { font-size: 20px; margin: 0; }

        /* Tablas */
        .table {
            --bs-table-bg: transparent;
            --bs-table-color: var(--zf-verde);
            margin-bottom: 0;
        }

        .table th {
            font-size: 13px;
            font-weight: 700;
            border-bottom: 1px solid var(--zf-rosa-suave);
            padding: 10px 12px;
        }

        .table td {
            border-bottom: 1px solid var(--zf-rosa-suave);
            padding: 10px 12px;
        }

        .table-hover > tbody > tr:hover > * {
            --bs-table-bg-state: var(--zf-gris-rosado);
        }

        /* Formularios */
        .form-label { font-weight: 700; font-size: 14px; }

        .form-control,
        .form-select {
            border: 2px solid var(--zf-rosa-suave);
            border-radius: 10px;
            min-height: 48px;
            color: var(--zf-verde);
        }

        .form-control:focus,
        .form-select:focus {
            border-color: var(--zf-rosa-antiguo);
            box-shadow: 0 0 0 3px rgba(196, 69, 90, .2);
        }

        .form-check-input:checked {
            background-color: var(--zf-verde);
            border-color: var(--zf-verde);
        }

        .modal-content { border: 0; border-radius: 16px; }
        .modal-header { border-bottom: 1px solid var(--zf-rosa-suave); }
        .modal-footer { border-top: 1px solid var(--zf-rosa-suave); }

        /* Chips (etiquetas pequeñas) */
        .zf-chip {
            display: inline-block;
            background: var(--zf-gris-rosado);
            border-radius: 10px;
            padding: 2px 10px;
            font-size: 12px;
            font-weight: 700;
        }

        .zf-chip-rojo { background: #F8D7DB; color: #8E2236; }
        .zf-chip-amarillo { background: #FCEFC7; color: #7A5B00; }
        .zf-chip-verde { background: #DCEBD7; color: var(--zf-verde); }
        .zf-chip-gris { background: #ECE7E8; color: #6B6466; }

        /* Contador redondo de las columnas */
        .zf-contador {
            background: var(--zf-verde);
            color: var(--zf-fondo);
            border-radius: 12px;
            padding: 1px 9px;
            font: 700 13px 'Nunito Sans', sans-serif;
        }

        /* Espacio para la foto del arreglo */
        .zf-foto {
            background: var(--zf-rosa-suave);
            border-radius: 8px;
            width: 54px;
            height: 54px;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
        }

        /* Tarjetas de indicadores (como el dashboard) */
        .zf-kpi {
            background: var(--zf-blanco);
            border-radius: 12px;
            padding: 18px;
            height: 100%;
        }

        .zf-kpi small { display: block; margin-bottom: 6px; }
        .zf-kpi b { font-family: 'Fraunces', serif; font-size: 30px; font-weight: 600; }

        /* Tablero Kanban */
        .zf-tablero {
            display: grid;
            grid-template-columns: repeat(5, minmax(230px, 1fr));
            gap: 14px;
            overflow-x: auto;
            padding-bottom: 8px;
        }

        .zf-columna h2 {
            background: var(--zf-rosa-suave);
            border-radius: 10px;
            padding: 10px 12px;
            margin: 0 0 12px;
            font-size: 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .zf-tarjeta {
            background: var(--zf-blanco);
            border-radius: 10px;
            padding: 12px;
            margin-bottom: 12px;
        }

        .zf-tarjeta h3 { font-size: 16px; margin: 0; }
        .zf-tarjeta p { margin: 2px 0; }
        .zf-tarjeta .zf-chip { margin-top: 8px; }
        .zf-descripcion { margin-top: 8px !important; font-size: 14px; }

        /* Muestra de color y foto pequeña en las tablas */
        .zf-color {
            display: inline-block;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            border: 1px solid var(--zf-rosa-suave);
            margin-right: 4px;
            vertical-align: middle;
        }

        .zf-miniatura {
            width: 40px;
            height: 40px;
            object-fit: cover;
            border-radius: 8px;
        }
    </style>
</head>
<body>
    {{-- Layout temporal del I5. Se reemplaza por el layout de administración del I2. --}}
    @php
        // Rol del empleado conectado (null si no hay sesión o si es cliente)
        $rol = auth()->user()?->empleado?->rol?->slug;
        $nombreRol = ['admin' => 'Administrador', 'florista' => 'Florista', 'repartidor' => 'Repartidor'][$rol] ?? null;
    @endphp

    <nav class="navbar navbar-expand-lg zf-top">
        <div class="container-fluid p-0">
            <a class="zf-marca me-4" href="{{ $rol === 'repartidor' ? route('repartidor.panel') : route('taller.tablero') }}">Floristería Zafiro</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuTaller" aria-label="Abrir menú">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="menuTaller">
                <ul class="navbar-nav me-auto">
                    @if (! $rol || in_array($rol, ['admin', 'florista']))
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('taller.tablero') ? 'active' : '' }}" href="{{ route('taller.tablero') }}">Kanban</a>
                        </li>
                    @endif
                    @if (! $rol || $rol === 'admin')
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('admin.insumos.*') ? 'active' : '' }}" href="{{ route('admin.insumos.index') }}">Insumos</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('admin.inventario.*') ? 'active' : '' }}" href="{{ route('admin.inventario.index') }}">Inventario</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('admin.categorias-insumo.*') ? 'active' : '' }}" href="{{ route('admin.categorias-insumo.index') }}">Categorías</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('admin.unidades.*') ? 'active' : '' }}" href="{{ route('admin.unidades.index') }}">Unidades</a>
                        </li>
                    @endif
                    @if (! $rol || in_array($rol, ['admin', 'repartidor']))
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('repartidor.panel') ? 'active' : '' }}" href="{{ route('repartidor.panel') }}">Entregas</a>
                        </li>
                    @endif
                </ul>

                @auth
                    <div class="d-flex flex-wrap align-items-center gap-3 py-2 py-lg-0">
                        <span class="small">
                            {{ auth()->user()->nombre }}@if ($nombreRol) · {{ $nombreRol }}@endif
                        </span>
                        @if (Route::has('logout'))
                            <form method="POST" action="{{ route('logout') }}" class="m-0">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline-primary">Cerrar sesión</button>
                            </form>
                        @endif
                    </div>
                @endauth
            </div>
        </div>
    </nav>

    <main class="zf-contenido">
        @yield('contenido')
    </main>

    {{-- Aquí aparecen los avisos de "guardado" o "error" --}}
    <div id="zfAlertas" class="position-fixed top-0 end-0 p-3" style="z-index: 1100;"></div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="{{ asset('js/taller/utilidades.js') }}"></script>
    @stack('scripts')
</body>
</html>
