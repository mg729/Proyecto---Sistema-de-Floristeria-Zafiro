@extends('layouts.publico')

@section('title', 'Floristería Zafiro · Flores para quien más quieres')

@section('content')
@php
$banners = [
['archivo' => 'banner-arreglo-elegante.jpg', 'titulo' => 'Arreglos únicos Zafiro'],
['archivo' => 'banner-ramo-primavera.jpg', 'titulo' => 'Ramos hechos a mano'],
['archivo' => 'banner-flores-blancas.jpg', 'titulo' => 'Flores para cada ocasión'],
['archivo' => 'banner-ramo-rosado.jpg', 'titulo' => 'Detalles que enamoran'],
['archivo' => 'banner-jardin.jpg', 'titulo' => 'Frescura recién cortada'],
['archivo' => 'banner-rosas.jpg', 'titulo' => 'Rosas que hablan por ti'],
];
@endphp

<section id="bannerPrincipal" class="banner zf-hero carousel slide" data-bs-ride="carousel" data-bs-interval="4000" aria-label="Arreglos florales Floristería Zafiro">

    <div class="container py-5">
        <div class="row align-items-center">
            <div class="col-lg-7 col-xl-6">
                <span class="zf-etiqueta">Hecho a mano, entregado con cariño</span>
                <h1 class="display-4 mt-4">Flores para<br>quien más<br>quieres.</h1>
                <p class="lead mt-4">
                    Elige un arreglo del catálogo o diséñalo tú mismo en 3D. Tú escoges la fecha y el turno de
                    entrega, nosotros nos encargamos del resto.
                </p>
                
            </div>
            <div class="col-lg-7 col-xl-6">
                <div class="carousel-indicators zf-banner-indicadores">
                    @foreach ($banners as $banner)
                    <button type="button" data-bs-target="#bannerPrincipal" data-bs-slide-to="{{ $loop->index }}" class="{{ $loop->first ? 'active' : '' }}" aria-current="{{ $loop->first ? 'true' : 'false' }}" aria-label="Ver {{ $banner['titulo'] }}"></button>
                    @endforeach
                </div>

                <div class="carousel-inner zf-banner-carrusel">
                    @foreach ($banners as $banner)
                    <div class="carousel-item {{ $loop->first ? 'active' : '' }}">
                        <img class="d-block w-100 zf-banner-imagen" src="{{ asset('img/banners/' . $banner['archivo']) }}" alt="{{ $banner['titulo'] }}">
                    </div>
                    @endforeach
                </div>

                <button class="carousel-control-prev zf-banner-control" type="button" data-bs-target="#bannerPrincipal" data-bs-slide="prev">
                    <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                    <span class="visually-hidden">Anterior</span>
                </button>
                <button class="carousel-control-next zf-banner-control" type="button" data-bs-target="#bannerPrincipal" data-bs-slide="next">
                    <span class="carousel-control-next-icon" aria-hidden="true"></span>
                    <span class="visually-hidden">Siguiente</span>
                </button>

            </div>
        </div>
    </div>
</section>

<div class="bg-white py-3">
    <div class="container">
        <p class="text-center text-muted small mb-0">
            Hecho a mano · Entrega programada · Diseño en 3D · Factura fiscal incluida
        </p>
    </div>
</div>

<section class="zf-seccion" id="ocasiones">
    <div class="container">
        <div class="text-center mb-5">
            <span class="zf-etiqueta">Catálogo floral</span>
            <h2 class="display-6 mt-3">Elige tus flores.</h2>
            <p class="text-muted mb-0">Cada ocasión tiene su flor. Encuentra la tuya.</p>
        </div>

        <div class="zf-filtros-inicio d-flex flex-nowrap align-items-center gap-2 mb-5" data-filtro-ocasiones>
            <button class="btn btn-sm zf-boton-filtro zf-boton-principal active" type="button" data-ocasion-filtro="todos">Todos</button>
            @foreach ($ocasiones as $ocasion)
            <button class="btn btn-sm zf-boton-filtro btn-outline-secondary" type="button" data-ocasion-filtro="{{ $ocasion->slug }}">{{ $ocasion->nombre }}</button>
            @endforeach
        </div>

        <div class="row g-4 mb-5" data-categorias-inicio data-url="{{ route('inicio.categorias') }}">
            @foreach ($categoriasInicio as $categoria)
            <div class="col-md-4">
                <a class="text-decoration-none" href="{{ $categoria['url'] }}">
                    <article class="zf-tarjeta h-100 overflow-hidden">
                        @if ($categoria['imagen'])
                        <img class="w-100 object-fit-cover" style="height: 220px;" src="{{ $categoria['imagen'] }}" alt="{{ $categoria['titulo'] }}">
                        @else
                        <div class="zf-tarjeta-imagen" style="height: 220px;"></div>
                        @endif
                        <div class="p-4">
                            <span class="zf-etiqueta">{{ $categoria['etiqueta'] }}</span>
                            <h3 class="h5 mt-3 mb-2">{{ $categoria['titulo'] }}</h3>
                            <p class="text-muted small mb-0">{{ $categoria['descripcion'] }}</p>
                        </div>
                    </article>
                </a>
            </div>
            @endforeach
        </div>

        <div class="row g-4" data-tarjetas-arreglos>
            @forelse ($arreglos as $arreglo)
            @php
            $ocasionPrincipal = $arreglo->ocasiones->first();
            $slugsOcasion = $arreglo->ocasiones->pluck('slug')->implode(',');
            $imagen = $arreglo->imagenes->first();
            $precioMinimo = $arreglo->variantes->min('precio');
            @endphp
            <div class="col-md-6 col-xl-4" data-ocasion="{{ $slugsOcasion }}">
                <x-tarjeta-arreglo
                    :nombre="$arreglo->nombre"
                    :ocasion="$ocasionPrincipal?->nombre ?? 'Especial'"
                    :formato="$arreglo->formato?->nombre"
                    :precio="number_format((float) $precioMinimo, 2, '.', ',')"
                    :variante="$arreglo->slug" Vista de demostración
                    :imagen="$imagen ? asset($imagen->ruta) : null"
                    :ruta="route('catalogo')" />
            </div>
            @empty
            <div class="col-12">
                <p class="text-center text-muted mb-0">Aún no hay arreglos disponibles para mostrar.</p>
            </div>
            @endforelse
        </div>

        <div class="text-center mt-5">
            <a class="btn zf-boton-principal" href="{{ route('catalogo') }}">Ver todo el catálogo</a>
        </div>
    </div>
</section>

<section class="zf-seccion zf-seccion--rosa" id="promociones-descuentos">
    <div class="container">
        <div class="text-center mb-5">
            <span class="zf-etiqueta">Promociones</span>
            <h2 class="display-6 mt-3">Descuentos y promociones activos.</h2>
            <p class="text-muted mb-0">Aprovecha las promociones vigentes ahora mismo.</p>
        </div>

        @if ($promociones->isNotEmpty())
            <div class="d-flex justify-content-between align-items-end gap-3 mb-3">
                <div>
                    <h3 class="h5 mb-1">Promociones activas</h3>
                    <p class="text-muted small mb-0">Descuentos que se aplican automáticamente al comprar los arreglos participantes.</p>
                </div>
                <span class="badge bg-white text-dark border">{{ $promociones->count() }} vigentes</span>
            </div>

            <div class="row g-4 mb-5">
                @foreach ($promociones as $promocion)
                    @php
                        $valor = (float) $promocion->valor;
                        $descuento = $promocion->tipo_descuento === 'porcentaje'
                            ? rtrim(rtrim(number_format($valor, 2, '.', ''), '0'), '.') . '%'
                            : 'L ' . number_format($valor, 2, '.', ',');
                        $alcance = $promocion->ocasion
                            ? 'Válida en ' . $promocion->ocasion->nombre
                            : ($promocion->arreglos->isNotEmpty()
                                ? 'Válida en ' . $promocion->arreglos->take(2)->pluck('nombre')->implode(', ') . ($promocion->arreglos->count() > 2 ? ' y más' : '')
                                : 'Válida en todos los arreglos');
                        if ($promocion->tienda) {
                            $alcance .= ' · ' . $promocion->tienda->nombre;
                        }
                    @endphp
                    <div class="col-md-6 col-xl-4">
                        <article class="zf-tarjeta p-4 h-100 d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-start gap-3">
                                <span class="zf-etiqueta">{{ $promocion->tipo_descuento === 'porcentaje' ? 'Descuento' : 'Bono' }}</span>
                                <span class="badge bg-dark fs-6">{{ $descuento }}</span>
                            </div>
                            <h4 class="h5 mt-3">{{ $promocion->nombre }}</h4>
                            <p class="text-muted small flex-grow-1">{{ $promocion->descripcion }}</p>
                            <div class="small text-muted mb-3">
                                <div><i class="bi bi-calendar3 me-1"></i>Vigente hasta {{ $promocion->fecha_fin->format('d/m/Y') }}</div>
                                <div><i class="bi bi-shop me-1"></i>{{ $alcance }}</div>
                            </div>
                            <a class="btn zf-boton-secundario btn-sm align-self-start" href="{{ route('catalogo', ['promocion' => $promocion->id]) }}">Ver arreglos</a>
                        </article>
                    </div>
                @endforeach
            </div>
        @endif

        @if ($promociones->isEmpty())
            <div class="zf-tarjeta p-4 text-center">
                <p class="text-muted mb-0">No hay promociones activas en este momento.</p>
            </div>
        @endif
    </div>
</section>

<section class="zf-seccion zf-seccion--oliva" id="creador">
    <div class="container text-center">
        <span class="zf-etiqueta">Creador 3D</span>
        <h2 class="display-6 mt-3">Diseña tu propio arreglo.</h2>
        <p class="mx-auto" style="max-width: 46rem;">
            Elige la base, las flores y los complementos, míralo girar en pantalla y mira el precio cambiar al
            instante.
        </p>
        @if (Route::has('creador'))
        <a class="btn zf-boton-principal mt-3" href="{{ route('creador') }}">Abrir el creador</a>
        @else
        <a class="btn zf-boton-principal mt-3" href="{{ route('inicio', ['seccion' => 'ocasiones']) }}">Explorar flores</a>
        @endif
    </div>
</section>

<section class="zf-seccion" id="visitanos">
    <div class="container">
        <div class="row g-4 align-items-center">
            <div class="col-lg-12">
                <span class="zf-etiqueta">Visítanos en tienda</span>
                <h2 class="display-6 mt-3">Pasa por un tallo suelto, un ramo listo o una idea.</h2>
                <p class="text-muted">{{ $empresa?->direccion_fiscal ?? 'Dirección fiscal no disponible.' }}</p>
                <a class="btn zf-boton-secundario" href="https://maps.app.goo.gl/MSRQfGnVWMgNkaht6" target="_blank" rel="noopener noreferrer">Cómo llegar</a>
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
        const categorias = document.querySelector('[data-categorias-inicio]');
        if (!contenedorFiltros) {
            return;
        }

        const renderCategorias = (items) => {
            if (!categorias) return;
            categorias.innerHTML = items.map((item) => {
                const imagen = item.imagen
                    ? `<img class="w-100 object-fit-cover" style="height: 220px;" src="${item.imagen}" alt="${item.titulo}">`
                    : `<div class="zf-tarjeta-imagen" style="height: 220px;"></div>`;
                return `
                <div class="col-md-4">
                    <a class="text-decoration-none" href="${item.url}">
                        <article class="zf-tarjeta h-100 overflow-hidden">
                            ${imagen}
                            <div class="p-4">
                                <span class="zf-etiqueta">${item.etiqueta}</span>
                                <h3 class="h5 mt-3 mb-2">${item.titulo}</h3>
                                <p class="text-muted small mb-0">${item.descripcion}</p>
                            </div>
                        </article>
                    </a>
                </div>`;
            }).join('');
        };

        const cargarCategorias = async (filtro) => {
            if (!categorias?.dataset.url) return;
            categorias.style.opacity = '0.55';
            try {
                const res = await fetch(`${categorias.dataset.url}?ocasion=${encodeURIComponent(filtro)}`, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                });
                if (!res.ok) return;
                const data = await res.json();
                renderCategorias(data.items || []);
            } finally {
                categorias.style.opacity = '1';
            }
        };

        contenedorFiltros.addEventListener('click', (evento) => {
            const boton = evento.target.closest('[data-ocasion-filtro]');
            if (!boton) {
                return;
            }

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
            cargarCategorias(filtro);
        });
    });
</script>
@endpush