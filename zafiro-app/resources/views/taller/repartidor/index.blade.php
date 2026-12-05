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
        <div class="d-flex flex-wrap gap-2">
            <input type="search" id="filtroBuscar" class="form-control w-auto" placeholder="Buscar pedido, destinatario o dirección" aria-label="Buscar entrega">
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
    {{-- Las direcciones llevan un 0 que repartidor.js cambia por el número de la entrega --}}
    <div id="entregas"
         data-url="{{ route('api.repartidor.entregas') }}"
         data-salida="{{ route('api.repartidor.entregas.salida', ['entrega' => 0]) }}"
         data-confirmacion="{{ route('api.repartidor.entregas.confirmacion', ['entrega' => 0]) }}">
        @foreach (['por_salir' => 'Por salir', 'en_ruta' => 'En ruta', 'entregadas' => 'Entregadas recientes'] as $clave => $titulo)
            <section class="tl-seccion mb-4">
                <h2>{{ $titulo }} <span class="tl-contador" id="contador-{{ $clave }}">0</span></h2>
                <div class="row g-3" id="seccion-{{ $clave }}">
                    <div class="col-12"><p class="tl-vacio">Cargando…</p></div>
                </div>
            </section>
        @endforeach
    </div>

    {{-- Modal para confirmar la entrega con foto de evidencia --}}
    <div class="modal fade" id="modalEntrega" tabindex="-1">
        <div class="modal-dialog">
            <form class="modal-content" id="formEntrega" enctype="multipart/form-data" novalidate>
                <div class="modal-header">
                    <h2 class="modal-title h5" id="tituloEntrega">Confirmar entrega</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label" for="recibidoPor">Recibido por</label>
                        <input type="text" id="recibidoPor" name="recibido_por" class="form-control" maxlength="120" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="fotoEvidencia">Foto de evidencia (JPG, PNG o WEBP, máximo 4 MB)</label>
                        <input type="file" id="fotoEvidencia" name="foto_evidencia" class="form-control" accept="image/jpeg,image/png,image/webp" capture="environment" required>
                    </div>
                    <div>
                        <label class="form-label" for="observaciones">Observaciones</label>
                        <input type="text" id="observaciones" name="observaciones" class="form-control" maxlength="255">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-suave" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Confirmar entrega</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/taller/utilidades.js') }}"></script>
    <script src="{{ asset('js/taller/repartidor.js') }}"></script>
@endpush
