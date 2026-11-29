@extends('layouts.publico')

@section('title', 'Catálogo floral · Floristería Zafiro')

@section('content')
    <section class="py-5 bg-white">
        <div class="container">
            <nav aria-label="Ruta de navegación">
                <ol class="breadcrumb small mb-4">
                    <li class="breadcrumb-item"><a href="{{ route('inicio') }}">Catálogo</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Arreglos por ocasión</li>
                </ol>
            </nav>

            <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
                <div>
                    <span class="zf-etiqueta">Colección</span>
                    <h1 class="display-6 mt-3 mb-1">Arreglos por ocasión</h1>
                    <p class="text-muted mb-0">Cada arreglo se ofrece en tamaños Estándar, Premium y Deluxe.</p>
                </div>
                <span class="text-muted small">Mostrando 6 de 24 arreglos</span>
            </div>

            <div class="row g-4">
                <aside class="col-lg-3">
                    <div class="zf-tarjeta p-4">
                        <h2 class="h6 text-uppercase">Ocasión</h2>
                        <div class="d-grid gap-1">
                            @foreach (['Amor', 'Temporada', 'Bodas', 'Cumpleaños', 'Aniversarios', 'Condolencias'] as $ocasion)
                                <button class="btn btn-sm text-start {{ $loop->first ? 'zf-boton-principal' : 'btn-outline-secondary' }}" type="button">{{ $ocasion }}</button>
                            @endforeach
                        </div>
                        <h2 class="h6 text-uppercase mt-4">Formato</h2>
                        <div class="d-grid gap-1">
                            @foreach (['Ramo', 'Caja sombrerera', 'Centro de mesa'] as $formato)
                                <button class="btn btn-sm btn-outline-secondary text-start" type="button">{{ $formato }}</button>
                            @endforeach
                        </div>
                    </div>
                </aside>

                <div class="col-lg-9">
                    <div class="row g-4">
                        <div class="col-md-6 col-xl-4">
                            <x-tarjeta-arreglo nombre="Ramo Rosas Rojas" ocasion="Amor" formato="Ramo" precio="650.00" variante="ramo-rosas-rojas" :ruta="route('inicio', ['seccion' => 'ocasiones'])" />
                        </div>
                        <div class="col-md-6 col-xl-4">
                            <x-tarjeta-arreglo nombre="Caja Blush de Bodas" ocasion="Bodas" formato="Caja sombrerera" precio="890.00" variante="caja-blush-bodas" :ruta="route('inicio', ['seccion' => 'ocasiones'])" />
                        </div>
                        <div class="col-md-6 col-xl-4">
                            <x-tarjeta-arreglo nombre="Centro de Mesa Lirios" ocasion="Aniversarios" formato="Centro de mesa" precio="720.00" variante="centro-lirios" :ruta="route('inicio', ['seccion' => 'ocasiones'])" />
                        </div>
                        <div class="col-md-6 col-xl-4">
                            <x-tarjeta-arreglo nombre="Ramo Girasoles" ocasion="Cumpleaños" formato="Ramo" precio="480.00" variante="ramo-girasoles" :ruta="route('inicio', ['seccion' => 'ocasiones'])" />
                        </div>
                        <div class="col-md-6 col-xl-4">
                            <x-tarjeta-arreglo nombre="Caja Peonías" ocasion="Temporada" formato="Caja sombrerera" precio="760.00" variante="caja-peonias" :ruta="route('inicio', ['seccion' => 'ocasiones'])" />
                        </div>
                        <div class="col-md-6 col-xl-4">
                            <x-tarjeta-arreglo nombre="Centro Paz Blanca" ocasion="Condolencias" formato="Centro de mesa" precio="690.00" variante="centro-paz-blanca" :ruta="route('inicio', ['seccion' => 'ocasiones'])" />
                        </div>
                    </div>

                    <div class="text-center mt-5">
                        <button class="btn zf-boton-secundario" type="button">Cargar más arreglos</button>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
