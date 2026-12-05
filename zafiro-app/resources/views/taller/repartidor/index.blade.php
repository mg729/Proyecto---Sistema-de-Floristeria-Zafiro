@extends('layouts.admin')

@section('title', 'Entregas · Floristería Zafiro')
@section('titulo', $esRepartidor ? 'Mis entregas' : 'Entregas a domicilio')
@section('subtitulo', 'Pedidos pagados listos para salir, los que van en ruta y las últimas entregas.')

@push('styles')
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/taller.css') }}" rel="stylesheet">
@endpush

@section('content')
<div class="tl-pagina">
    @include('taller._menu')

    <div class="tl-acciones">
        <div>
            @unless ($esRepartidor)
                <select id="filtroTienda" class="form-select w-auto" aria-label="Sucursal">
                    <option value="">Todas las sucursales</option>
                    @foreach ($tiendas as $tienda)
                        <option value="{{ $tienda->id }}">{{ $tienda->nombre }}</option>
                    @endforeach
                </select>
            @endunless
        </div>
        <button type="button" class="btn btn-suave" id="btnActualizar">
            <i class="bi bi-arrow-clockwise"></i> Actualizar
        </button>
    </div>

    {{-- Las tarjetas las pinta repartidor.js con los datos de la base --}}
    <div id="entregas" data-url="{{ route('api.repartidor.entregas') }}">
        @foreach (['por_salir' => 'Por salir', 'en_ruta' => 'En ruta', 'entregadas' => 'Entregadas recientes'] as $clave => $titulo)
            <section class="tl-seccion mb-4">
                <h2>{{ $titulo }} <span class="tl-contador" id="contador-{{ $clave }}">0</span></h2>
                <div class="row g-3" id="seccion-{{ $clave }}">
                    <div class="col-12"><p class="tl-vacio">Cargando…</p></div>
                </div>
            </section>
        @endforeach
    </div>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/taller/utilidades.js') }}"></script>
    <script src="{{ asset('js/taller/repartidor.js') }}"></script>
@endpush
