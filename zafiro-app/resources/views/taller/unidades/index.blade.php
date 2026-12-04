@extends('taller.layout-temporal')

@section('titulo', 'Unidades de medida')

@section('contenido')
<div class="zf-titulo">
    <div>
        <h1>Unidades de medida</h1>
        <p>Cómo se cuenta cada insumo: tallos, ramas, unidades, metros.</p>
    </div>
    <button class="btn btn-primary" id="btnNuevaUnidad">
        <i class="bi bi-plus-lg"></i> Nueva unidad
    </button>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Nombre</th>
                    <th>Abreviatura</th>
                    <th class="text-end">Insumos que la usan</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody id="tablaUnidades" data-url="{{ route('admin.unidades.index') }}">
                <tr><td colspan="4" class="text-center py-4">Cargando…</td></tr>
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="modalUnidad" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" id="formUnidad" novalidate>
            <div class="modal-header">
                <h2 class="modal-title h5" id="tituloModalUnidad">Nueva unidad</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label" for="unidadNombre">Nombre</label>
                    <input type="text" id="unidadNombre" name="nombre" class="form-control" maxlength="30" required>
                </div>
                <div>
                    <label class="form-label" for="unidadAbreviatura">Abreviatura</label>
                    <input type="text" id="unidadAbreviatura" name="abreviatura" class="form-control" maxlength="10" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-suave" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary">Guardar</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/taller/unidades.js') }}"></script>
@endpush
