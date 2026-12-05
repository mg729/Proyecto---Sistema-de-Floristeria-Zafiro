@extends('layouts.admin')

@section('title', 'Insumos · Floristería Zafiro')
@section('titulo', 'Insumos')
@section('subtitulo', 'Bases, flores, follajes y complementos con que se arman los arreglos.')

@push('styles')
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/taller.css') }}" rel="stylesheet">
@endpush

@section('content')
<div class="tl-pagina">
    @include('taller._menu')

    <div class="tl-acciones justify-content-end">
        <button class="btn btn-primary" id="btnNuevoInsumo">
            <i class="bi bi-plus-lg"></i> Nuevo insumo
        </button>
    </div>

{{-- Filtros: cambian la tabla en vivo, sin recargar --}}
<div class="card mb-3">
    <div class="card-body row g-2">
        <div class="col-12 col-md-6">
            <input type="search" id="filtroBuscar" class="form-control" placeholder="Buscar por nombre o SKU" aria-label="Buscar">
        </div>
        <div class="col-6 col-md-3">
            <select id="filtroCategoria" class="form-select" aria-label="Categoría">
                <option value="">Todas las categorías</option>
                @foreach ($categorias as $categoria)
                    <option value="{{ $categoria->id }}">{{ $categoria->nombre }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-3">
            <select id="filtroActivo" class="form-select" aria-label="Estado">
                <option value="">Activos e inactivos</option>
                <option value="1">Solo activos</option>
                <option value="0">Solo inactivos</option>
            </select>
        </div>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Foto</th>
                    <th>SKU</th>
                    <th>Nombre</th>
                    <th>Categoría</th>
                    <th>Unidad</th>
                    <th class="text-end">Precio componente</th>
                    <th>Creador</th>
                    <th>Estado</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody id="tablaInsumos" data-url="{{ route('api.admin.insumos.index') }}" data-storage="{{ asset('storage') }}">
                <tr><td colspan="9" class="text-center py-4">Cargando…</td></tr>
            </tbody>
        </table>
    </div>
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span class="small" id="resumenInsumos"></span>
        <div class="d-flex gap-2">
            <button class="btn btn-sm btn-suave" id="btnAnterior"><i class="bi bi-chevron-left"></i> Anterior</button>
            <button class="btn btn-sm btn-suave" id="btnSiguiente">Siguiente <i class="bi bi-chevron-right"></i></button>
        </div>
    </div>
</div>

{{-- Modal para crear o editar --}}
<div class="modal fade" id="modalInsumo" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form class="modal-content" id="formInsumo" enctype="multipart/form-data" novalidate>
            <div class="modal-header">
                <h2 class="modal-title h5" id="tituloModalInsumo">Nuevo insumo</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body row g-3">
                <div class="col-md-4">
                    <label class="form-label" for="insumoSku">SKU</label>
                    <input type="text" id="insumoSku" name="sku" class="form-control" maxlength="30" required>
                </div>
                <div class="col-md-8">
                    <label class="form-label" for="insumoNombre">Nombre</label>
                    <input type="text" id="insumoNombre" name="nombre" class="form-control" maxlength="120" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="insumoCategoria">Categoría</label>
                    <select id="insumoCategoria" name="categoria_insumo_id" class="form-select" required>
                        <option value="">Seleccione…</option>
                        @foreach ($categorias as $categoria)
                            <option value="{{ $categoria->id }}" data-slug="{{ $categoria->slug }}">{{ $categoria->nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="insumoUnidad">Unidad de medida</label>
                    <select id="insumoUnidad" name="unidad_medida_id" class="form-select" required>
                        <option value="">Seleccione…</option>
                        @foreach ($unidades as $unidad)
                            <option value="{{ $unidad->id }}">{{ $unidad->nombre }} ({{ $unidad->abreviatura }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label" for="insumoDescripcion">Descripción</label>
                    <textarea id="insumoDescripcion" name="descripcion" class="form-control" rows="2"></textarea>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="insumoPrecio">Precio componente (L)</label>
                    <input type="number" id="insumoPrecio" name="precio_componente" class="form-control" min="0" step="0.01" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="insumoColorNombre">Nombre del color</label>
                    <input type="text" id="insumoColorNombre" name="color_nombre" class="form-control" maxlength="40">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="insumoColor">Color (#RRGGBB)</label>
                    <div class="input-group">
                        <span class="input-group-text"><span class="tl-color m-0" id="muestraColor"></span></span>
                        <input type="text" id="insumoColor" name="color_hex" class="form-control" maxlength="7" placeholder="#C0392B">
                    </div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="insumoMaximo">Máximo por diseño</label>
                    <input type="number" id="insumoMaximo" name="max_por_diseno" class="form-control" min="1">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="insumoImagen">Foto (JPG, PNG o WEBP, máximo 4 MB)</label>
                    <input type="file" id="insumoImagen" name="imagen" class="form-control" accept="image/jpeg,image/png,image/webp">
                    <img id="fotoActual" class="tl-miniatura mt-2 d-none" alt="Foto actual del insumo">
                </div>
                <div class="col-12 d-flex flex-wrap gap-4">
                    <div class="form-check form-switch">
                        {{-- El hidden manda 0 cuando el checkbox está desmarcado --}}
                        <input type="hidden" name="visible_en_creador" value="0">
                        <input class="form-check-input" type="checkbox" name="visible_en_creador" value="1" id="chkCreador" checked>
                        <label class="form-check-label" for="chkCreador">Visible en el Creador</label>
                    </div>
                    <div class="form-check form-switch">
                        <input type="hidden" name="activo" value="0">
                        <input class="form-check-input" type="checkbox" name="activo" value="1" id="chkActivo" checked>
                        <label class="form-check-label" for="chkActivo">Activo</label>
                    </div>
                </div>

                {{-- Solo para bases: se muestra al elegir la categoría "Bases" --}}
                <fieldset class="col-12 row g-3 m-0 p-0 d-none" id="camposBase">
                    <legend class="h6 mt-2 mb-0">Datos de la base</legend>
                    <div class="col-md-6">
                        <label class="form-label" for="baseFormato">Formato de arreglo</label>
                        <select id="baseFormato" name="formato_arreglo_id" class="form-select">
                            <option value="">Seleccione…</option>
                            @foreach ($formatos as $formato)
                                <option value="{{ $formato->id }}">{{ $formato->nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="baseMaterial">Material</label>
                        <input type="text" id="baseMaterial" name="material" class="form-control" maxlength="60">
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label" for="baseMin">Tallos mín.</label>
                        <input type="number" id="baseMin" name="capacidad_min_tallos" class="form-control" min="1">
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label" for="baseMax">Tallos máx.</label>
                        <input type="number" id="baseMax" name="capacidad_max_tallos" class="form-control" min="1">
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label" for="baseDiametro">Apertura (cm)</label>
                        <input type="number" id="baseDiametro" name="diametro_apertura_cm" class="form-control" min="0" step="0.01">
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label" for="baseAltura">Altura (cm)</label>
                        <input type="number" id="baseAltura" name="altura_cm" class="form-control" min="0" step="0.01">
                    </div>
                    <div class="col-12 col-md-2">
                        <label class="form-label" for="baseCargo">Armado (L)</label>
                        <input type="number" id="baseCargo" name="cargo_armado" class="form-control" min="0" step="0.01">
                    </div>
                </fieldset>

                {{-- Solo para flores y follajes --}}
                <fieldset class="col-12 row g-3 m-0 p-0 d-none" id="camposFlor">
                    <legend class="h6 mt-2 mb-0">Datos botánicos</legend>
                    <div class="col-md-6">
                        <label class="form-label" for="florCientifico">Nombre científico</label>
                        <input type="text" id="florCientifico" name="nombre_cientifico" class="form-control" maxlength="120">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="florOrigen">Origen</label>
                        <input type="text" id="florOrigen" name="origen" class="form-control" maxlength="60">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="florVida">Vida en florero (días)</label>
                        <input type="number" id="florVida" name="vida_florero_dias" class="form-control" min="1" max="255">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="florTemporada">Temporada</label>
                        <input type="text" id="florTemporada" name="temporada" class="form-control" maxlength="60">
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="florCuidados">Cuidados</label>
                        <textarea id="florCuidados" name="cuidados" class="form-control" rows="2"></textarea>
                    </div>
                </fieldset>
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
    <script src="{{ asset('js/taller/insumos.js') }}"></script>
@endpush
