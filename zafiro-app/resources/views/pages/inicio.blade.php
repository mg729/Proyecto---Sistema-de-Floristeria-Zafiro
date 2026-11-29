@extends('layouts.publico')

@section('title', 'Floristería Zafiro · Flores para quien más quieres')

@section('content')
    <section class="zf-hero d-flex align-items-center">
        <div class="container py-5">
            <div class="row align-items-center">
                <div class="col-lg-7 col-xl-6">
                    <span class="zf-etiqueta">Hecho a mano, entregado con cariño</span>
                    <h1 class="display-4 mt-4">Flores para<br>quien más<br>quieres.</h1>
                    <p class="lead mt-4">
                        Elige un arreglo del catálogo o diséñalo tú mismo en 3D. Tú escoges la fecha y el turno de
                        entrega, nosotros nos encargamos del resto.
                    </p>
                    <div class="d-flex flex-wrap gap-3 mt-4">
                        <a class="btn zf-boton-principal" href="{{ route('catalogo') }}">Elegir mis flores</a>
                        <a class="btn zf-boton-secundario" href="{{ route('inicio', ['seccion' => 'creador']) }}">Crear mi arreglo</a>
                    </div>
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

            <div class="d-flex flex-wrap justify-content-center gap-2 mb-5" data-filtro-ocasiones>
                <button class="btn btn-sm zf-boton-principal active" type="button" data-ocasion-filtro="todos">Todos</button>
                <button class="btn btn-sm zf-boton-secundario" type="button" data-ocasion-filtro="cumpleanos">Cumpleaños</button>
                <button class="btn btn-sm zf-boton-secundario" type="button" data-ocasion-filtro="amor">Amor y aniversarios</button>
                <button class="btn btn-sm zf-boton-secundario" type="button" data-ocasion-filtro="condolencias">Condolencias</button>
                <button class="btn btn-sm zf-boton-secundario" type="button" data-ocasion-filtro="eventos">Eventos</button>
            </div>

            <div class="row g-4" data-tarjetas-arreglos>
                <div class="col-md-6 col-xl-4" data-ocasion="cumpleanos">
                    <x-tarjeta-arreglo nombre="Girasoles de Fiesta" ocasion="Cumpleaños" formato="Ramo" precio="480.00" variante="girasoles-fiesta" />
                </div>
                <div class="col-md-6 col-xl-4" data-ocasion="amor">
                    <x-tarjeta-arreglo nombre="Rosas Clásicas" ocasion="Amor y aniversarios" formato="Ramo" precio="650.00" variante="rosas-clasicas" />
                </div>
                <div class="col-md-6 col-xl-4" data-ocasion="condolencias">
                    <x-tarjeta-arreglo nombre="Paz Blanca" ocasion="Condolencias" formato="Centro de mesa" precio="690.00" variante="paz-blanca" />
                </div>
                <div class="col-md-6 col-xl-4" data-ocasion="eventos">
                    <x-tarjeta-arreglo nombre="Centro de Bienvenida" ocasion="Eventos" formato="Centro de mesa" precio="720.00" variante="centro-bienvenida" />
                </div>
                <div class="col-md-6 col-xl-4" data-ocasion="cumpleanos">
                    <x-tarjeta-arreglo nombre="Ramo Zafiro" ocasion="Cumpleaños" formato="Ramo" precio="560.00" variante="ramo-zafiro" />
                </div>
                <div class="col-md-6 col-xl-4" data-ocasion="amor">
                    <x-tarjeta-arreglo nombre="Caja Blush" ocasion="Amor y aniversarios" formato="Caja sombrerera" precio="760.00" variante="caja-blush" />
                </div>
            </div>

            <div class="text-center mt-5">
                <a class="btn zf-boton-principal" href="{{ route('catalogo') }}">Ver todo el catálogo</a>
            </div>
        </div>
    </section>

    <section class="zf-seccion zf-seccion--rosa">
        <div class="container">
            <div class="text-center mb-5">
                <span class="zf-etiqueta">Ocasiones</span>
                <h2 class="display-6 mt-3">Cada momento, bien hecho.</h2>
                <p class="text-muted mb-0">Algunas cosas se dicen mejor con flores.</p>
            </div>
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="zf-tarjeta p-4 h-100">
                        <h3 class="h5">Bodas y celebraciones</h3>
                        <p class="text-muted">Desde el ramo de la novia hasta los centros de mesa, diseñados contigo.</p>
                        <a class="btn zf-boton-secundario btn-sm" href="{{ route('catalogo') }}">Planear mi evento</a>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="zf-tarjeta p-4 h-100">
                        <h3 class="h5">Condolencias</h3>
                        <p class="text-muted">Un tributo sereno, preparado con cuidado y entregado a tiempo.</p>
                        <a class="btn zf-boton-secundario btn-sm" href="{{ route('catalogo') }}">Enviar un arreglo</a>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="zf-tarjeta p-4 h-100">
                        <h3 class="h5">Regalos y cumpleaños</h3>
                        <p class="text-muted">Flores con chocolates, peluches o globos y una tarjeta escrita por ti.</p>
                        <a class="btn zf-boton-secundario btn-sm" href="{{ route('catalogo') }}">Ver regalos</a>
                    </div>
                </div>
            </div>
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
                <div class="col-lg-6">
                    <span class="zf-etiqueta">Visítanos en tienda</span>
                    <h2 class="display-6 mt-3">Pasa por un tallo suelto, un ramo listo o una idea.</h2>
                    <p class="text-muted">[DIRECCIÓN DE LA TIENDA]</p>
                    <a class="btn zf-boton-secundario" href="https://www.google.com/maps" target="_blank" rel="noopener noreferrer">Cómo llegar</a>
                </div>
                <div class="col-lg-6">
                    <div class="zf-tarjeta p-4">
                        <h3 class="h5">Horario</h3>
                        <ul class="list-unstyled mb-0">
                            <li class="d-flex justify-content-between border-bottom py-2"><span>Lunes a viernes</span><strong>[HORARIO]</strong></li>
                            <li class="d-flex justify-content-between border-bottom py-2"><span>Sábado</span><strong>[HORARIO]</strong></li>
                            <li class="d-flex justify-content-between py-2"><span>Domingo</span><strong>[HORARIO]</strong></li>
                        </ul>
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
            if (!contenedorFiltros) {
                return;
            }

            contenedorFiltros.addEventListener('click', (evento) => {
                const boton = evento.target.closest('[data-ocasion-filtro]');
                if (!boton) {
                    return;
                }

                const filtro = boton.dataset.ocasionFiltro;
                contenedorFiltros.querySelectorAll('[data-ocasion-filtro]').forEach((item) => {
                    item.classList.toggle('active', item === boton);
                });
                tarjetas.forEach((tarjeta) => {
                    tarjeta.hidden = filtro !== 'todos' && tarjeta.dataset.ocasion !== filtro;
                });
            });
        });
    </script>
@endpush
