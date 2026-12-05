@extends('layouts.publico')

@section('title', 'Catálogo floral · Floristería Zafiro')

@section('content')
    <section class="py-5 bg-white">
        <div class="container">
            <nav aria-label="Ruta de navegación">
                <ol class="breadcrumb small mb-4">
                    <li class="breadcrumb-item"><a href="{{ route('inicio') }}">Inicio</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Catálogo</li>
                </ol>
            </nav>

            @if ($promocion)
                @php
                    $valorPromocion = (float) $promocion->valor;
                    $descuentoPromocion = $promocion->tipo_descuento === 'porcentaje'
                        ? rtrim(rtrim(number_format($valorPromocion, 2, '.', ''), '0'), '.') . '%'
                        : 'L ' . number_format($valorPromocion, 2, '.', ',');
                @endphp
                <div class="alert alert-light border d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                    <div>
                        <span class="zf-etiqueta">Promoción activa</span>
                        <h2 class="h5 mt-2 mb-1">
                            {{ $promocion->nombre }}
                            <span class="badge bg-dark ms-1">{{ $descuentoPromocion }}</span>
                        </h2>
                        <p class="text-muted mb-1">{{ $promocion->descripcion }}</p>
                        <span class="small text-muted">Vigente hasta {{ $promocion->fecha_fin->format('d/m/Y') }}</span>
                    </div>
                    <a class="btn btn-sm btn-outline-secondary" href="{{ route('catalogo') }}">Ver todo el catálogo</a>
                </div>
            @endif

            <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
                <div>
                    <span class="zf-etiqueta">Colección</span>
                    <h1 class="display-6 mt-3 mb-1">{{ $promocion ? 'Arreglos con promoción' : 'Arreglos por ocasión' }}</h1>
                    <p class="text-muted mb-0">
                        {{ $promocion
                            ? 'Estos son los arreglos incluidos en la promoción seleccionada.'
                            : 'Cada arreglo se ofrece en tamaños Estándar, Premium y Deluxe.' }}
                    </p>
                </div>
                <span class="text-muted small">Mostrando {{ $arreglos->count() }} arreglos</span>
            </div>

            @php
                $formatos = $arreglos->pluck('formato')->filter()->unique('id')->values();
                $iconosOcasion = [
                    'san-valentin' => 'bi-heart-fill',
                    'dia-de-la-madre' => 'bi-flower1',
                    'cumpleanos' => 'bi-cake2',
                    'aniversario' => 'bi-calendar-heart',
                    'bodas' => 'bi-gem',
                    'condolencias' => 'bi-flower2',
                    'graduacion' => 'bi-mortarboard',
                    'nacimiento' => 'bi-balloon-heart',
                    'navidad' => 'bi-tree',
                    'dia-del-padre' => 'bi-gift',
                    'agradecimiento' => 'bi-hand-thumbs-up',
                    'reconciliacion' => 'bi-arrow-through-heart',
                    'inauguracion' => 'bi-building',
                    'bienvenida' => 'bi-door-open',
                    'pronta-recuperacion' => 'bi-bandaid',
                    'amor-y-amistad' => 'bi-hearts',
                    'dia-de-la-mujer' => 'bi-person-heart',
                    'corporativo' => 'bi-briefcase',
                    'despedida' => 'bi-send',
                    'solo-porque-si' => 'bi-stars',
                ];
            @endphp
            <div class="row g-4">
                <aside class="col-lg-3">
                    <div class="zf-tarjeta p-4">
                        <h2 class="h6 text-uppercase">Ocasión</h2>
                        <div class="d-grid gap-1" data-filtro-ocasiones>
                            <button class="btn btn-sm text-start zf-boton-principal active" type="button" data-ocasion-filtro="todos"><i class="bi bi-grid me-2" aria-hidden="true"></i>Todas</button>
                            @foreach ($ocasiones as $ocasion)
                                <button class="btn btn-sm btn-outline-secondary text-start" type="button" data-ocasion-filtro="{{ $ocasion->slug }}"><i class="bi {{ $iconosOcasion[$ocasion->slug] ?? 'bi-flower3' }} me-2" aria-hidden="true"></i>{{ $ocasion->nombre }}</button>
                            @endforeach
                        </div>
                        <h2 class="h6 text-uppercase mt-4">Formato</h2>
                        <div class="d-grid gap-1">
                            @foreach ($formatos as $formato)
                                <span class="btn btn-sm btn-outline-secondary text-start disabled">{{ $formato->nombre }}</span>
                            @endforeach
                        </div>
                    </div>
                </aside>

                <div class="col-lg-9">
                    <div class="row g-4" data-tarjetas-arreglos>
                        @forelse ($arreglos as $arreglo)
                            @php
                                $ocasionPrincipal = $arreglo->ocasiones->first();
                                $slugsOcasion = $arreglo->ocasiones->pluck('slug')->implode(',');
                                $imagen = $arreglo->imagenes->first();
                                $varianteMinima = $arreglo->variantes->sortBy('precio')->first();
                                $precioMinimo = $varianteMinima?->precio;
                            @endphp
                            <div class="col-md-6 col-xl-4" data-ocasion="{{ $slugsOcasion }}">
                                <x-tarjeta-arreglo
                                    :nombre="$arreglo->nombre"
                                    :ocasion="$ocasionPrincipal?->nombre ?? 'Especial'"
                                    :formato="$arreglo->formato?->nombre"
                                    :precio="number_format((float) $precioMinimo, 2, '.', ',')"
                                    :variante="$varianteMinima?->id"
                                    :imagen="$imagen ? asset($imagen->ruta) : null"
                                    :ir-al-carrito="true"
                                />
                            </div>
                        @empty
                            <div class="col-12">
                                <p class="text-center text-muted mb-0">No hay arreglos disponibles.</p>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const contenedorFiltros = document.querySelector('[data-filtro-ocasiones]');
            const tarjetas = document.querySelectorAll('[data-tarjetas-arreglos] [data-ocasion]');
            if (!contenedorFiltros) return;
            contenedorFiltros.addEventListener('click', (e) => {
                const boton = e.target.closest('[data-ocasion-filtro]');
                if (!boton) return;
                const filtro = boton.dataset.ocasionFiltro;
                contenedorFiltros.querySelectorAll('[data-ocasion-filtro]').forEach((item) => {
                    item.classList.toggle('active', item === boton);
                    item.classList.toggle('zf-boton-principal', item === boton);
                    item.classList.toggle('btn-outline-secondary', item !== boton);
                });
                tarjetas.forEach((tarjeta) => {
                    const slugs = (tarjeta.dataset.ocasion || '').split(',').filter(Boolean);
                    tarjeta.hidden = filtro !== 'todos' && !slugs.includes(filtro);
                });
            });
        });
    </script>
@endpush
