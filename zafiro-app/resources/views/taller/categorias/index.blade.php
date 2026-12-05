@extends('layouts.admin')

@section('title', 'Categorías de insumo · Floristería Zafiro')
@section('titulo', 'Categorías de insumo')
@section('subtitulo', 'El paso del Creador dice en qué paso del asistente aparece cada categoría.')

@push('styles')
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/taller.css') }}" rel="stylesheet">
@endpush

@section('content')
<div class="tl-pagina">
    @include('taller._menu')

    <div class="tl-acciones">
        <input type="search" id="filtroBuscar" class="form-control w-auto" placeholder="Buscar categoría" aria-label="Buscar categoría">
        <button class="btn btn-primary" id="btnNuevaCategoria">
            <i class="bi bi-plus-lg"></i> Nueva categoría
        </button>
    </div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Orden</th>
                    <th>Nombre</th>
                    <th>Paso del Creador</th>
                    <th>Descripción</th>
                    <th class="text-end">Insumos</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody id="tablaCategorias" data-url="{{ route('api.admin.categorias-insumo.index') }}">
                <tr><td colspan="6" class="text-center py-4">Cargando…</td></tr>
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="modalCategoria" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" id="formCategoria" novalidate>
            <div class="modal-header">
                <h2 class="modal-title h5" id="tituloModalCategoria">Nueva categoría</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body row g-3">
                <div class="col-12">
                    <label class="form-label" for="categoriaNombre">Nombre</label>
                    <input type="text" id="categoriaNombre" name="nombre" class="form-control" maxlength="60" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="categoriaPaso">Paso del Creador</label>
                    <select id="categoriaPaso" name="paso_creador" class="form-select">
                        <option value="">No aparece en el Creador</option>
                        <option value="1">1 · Base</option>
                        <option value="2">2 · Flores</option>
                        <option value="3">3 · Follaje</option>
                        <option value="4">4 · Complementos</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="categoriaOrden">Orden</label>
                    <input type="number" id="categoriaOrden" name="orden" class="form-control" min="0" max="255">
                </div>
                <div class="col-12">
                    <label class="form-label" for="categoriaDescripcion">Descripción</label>
                    <input type="text" id="categoriaDescripcion" name="descripcion" class="form-control" maxlength="255">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-suave" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary">Guardar</button>
            </div>
        </form>
    </div>
</div>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/taller/utilidades.js') }}"></script>
    <script src="{{ asset('js/taller/categorias.js') }}"></script>
@endpush
