@extends('layouts.admin')

@section('title', 'Tablero de preparación · Floristería Zafiro')
@section('titulo', 'Tablero de preparación')
@section('subtitulo', $esFlorista ? 'Tus arreglos asignados, por etapa del taller.' : 'Cada arreglo por etapa del taller. Se actualiza solo cada minuto.')

@push('styles')
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/taller.css') }}" rel="stylesheet">
@endpush

@section('content')
<div class="tl-pagina">

    {{-- Filtros: cambian el tablero sin recargar --}}
    <div class="tl-acciones">
        <div class="d-flex flex-wrap gap-2">
            <input type="search" id="filtroBuscar" class="form-control w-auto" placeholder="Buscar pedido o cliente" aria-label="Buscar pedido o cliente">
            <input type="date" id="filtroFecha" class="form-control w-auto" aria-label="Fecha de entrega">
            @unless ($esFlorista)
                <select id="filtroTienda" class="form-select w-auto" aria-label="Sucursal">
                    <option value="">Todas las sucursales</option>
                    @foreach ($tiendas as $tienda)
                        <option value="{{ $tienda->id }}">{{ $tienda->nombre }}</option>
                    @endforeach
                </select>
                <select id="filtroFlorista" class="form-select w-auto" aria-label="Florista">
                    <option value="">Todos los floristas</option>
                    @foreach ($floristas as $florista)
                        <option value="{{ $florista->id }}">{{ $florista->nombre }} {{ $florista->apellido }}</option>
                    @endforeach
                </select>
            @endunless
        </div>
        <button type="button" class="btn btn-suave" id="btnActualizar">
            <i class="bi bi-arrow-clockwise"></i> Actualizar
        </button>
    </div>

    {{-- Las tarjetas las pinta tablero.js con los datos de la base --}}
    {{-- Las direcciones llevan un 0 que tablero.js cambia por el número del arreglo --}}
    <div class="tl-tablero" id="tablero"
         data-url="{{ route('api.taller.tablero') }}"
         data-receta="{{ route('api.taller.arreglos.receta', ['item' => 0]) }}"
         data-florista="{{ route('api.taller.arreglos.florista', ['item' => 0]) }}"
         data-estado="{{ route('api.taller.arreglos.estado', ['item' => 0]) }}"
         data-entrega-tienda="{{ route('api.taller.pedidos.entrega-tienda', ['pedido' => 0]) }}"
         data-es-admin="{{ $esAdmin ? '1' : '0' }}">
        @foreach (['pendiente' => 'Pendiente', 'en_armado' => 'En Armado', 'listo' => 'Listo', 'en_ruta' => 'En Ruta', 'entregado' => 'Entregado'] as $clave => $titulo)
            <section class="tl-columna">
                <h2>{{ $titulo }} <span class="tl-contador" id="contador-{{ $clave }}">0</span></h2>
                <div id="columna-{{ $clave }}">
                    <p class="tl-vacio">Cargando…</p>
                </div>
            </section>
        @endforeach
    </div>

    <p class="small mt-3 mb-0">
        <i class="bi bi-info-circle"></i>
        Pendiente, En Armado y Listo muestran cada arreglo; En Ruta y Entregado muestran el pedido completo.
        Un pedido listo sale a ruta solo después de pagado.
    </p>

    {{-- Modal para asignar florista (solo admin) --}}
    @if ($esAdmin)
        <div class="modal fade" id="modalFlorista" tabindex="-1">
            <div class="modal-dialog">
                <form class="modal-content" id="formFlorista" novalidate>
                    <div class="modal-header">
                        <h2 class="modal-title h5">Asignar florista</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body">
                        <label class="form-label" for="selectFlorista">Florista</label>
                        <select id="selectFlorista" name="florista_id" class="form-select" required>
                            <option value="">Seleccione…</option>
                            @foreach ($floristas as $florista)
                                <option value="{{ $florista->id }}">{{ $florista->nombre }} {{ $florista->apellido }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-suave" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Asignar</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Modal con la receta del arreglo --}}
    <div class="modal fade" id="modalReceta" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title h5" id="tituloReceta">Receta</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-3" id="descripcionReceta"></p>
                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead>
                                <tr>
                                    <th>Insumo</th>
                                    <th class="text-end">Cantidad</th>
                                </tr>
                            </thead>
                            <tbody id="tablaReceta"></tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-suave" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/taller/utilidades.js') }}"></script>
    <script src="{{ asset('js/taller/tablero.js') }}"></script>
@endpush
