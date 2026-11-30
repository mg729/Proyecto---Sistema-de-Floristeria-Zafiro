@extends('taller.layout-temporal')

@section('titulo', 'Insumos')

@section('contenido')
@php
    // Datos de ejemplo. Despues se borra este bloque y los datos llegan del controlador.
    $insumos = [
        ['sku' => 'FLR-ROS-ROJ', 'nombre' => 'Rosa roja', 'categoria' => 'Flores', 'unidad' => 'tallo', 'precio' => 25.00, 'color' => '#C0392B', 'creador' => true, 'activo' => true],
        ['sku' => 'FLR-GIR-AMA', 'nombre' => 'Girasol', 'categoria' => 'Flores', 'unidad' => 'tallo', 'precio' => 35.00, 'color' => '#F1C40F', 'creador' => true, 'activo' => true],
        ['sku' => 'FOL-EUC-VER', 'nombre' => 'Eucalipto', 'categoria' => 'Follajes', 'unidad' => 'rama', 'precio' => 15.00, 'color' => '#7DA27E', 'creador' => true, 'activo' => true],
        ['sku' => 'BAS-JAR-VID', 'nombre' => 'Jarrón de vidrio', 'categoria' => 'Bases', 'unidad' => 'und', 'precio' => 180.00, 'color' => null, 'creador' => true, 'activo' => true],
        ['sku' => 'MAT-CIN-SAT', 'nombre' => 'Cinta satinada', 'categoria' => 'Materiales', 'unidad' => 'm', 'precio' => 10.00, 'color' => null, 'creador' => false, 'activo' => false],
    ];
@endphp

<div class="zf-titulo">
    <div>
        <h1>Insumos</h1>
        <p>Bases, flores, follajes y complementos con que se arman los arreglos.</p>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalInsumo">
        <i class="bi bi-plus-lg"></i> Nuevo insumo
    </button>
</div>

<div class="card mb-3">
    <div class="card-body row g-2">
        <div class="col-12 col-md-6">
            <input type="search" class="form-control" placeholder="Buscar por nombre o SKU" aria-label="Buscar">
        </div>
        <div class="col-6 col-md-3">
            <select class="form-select">
                <option value="">Todas las categorías</option>
                <option>Bases</option>
                <option>Flores</option>
                <option>Follajes</option>
                <option>Complementos</option>
                <option>Materiales</option>
            </select>
        </div>
        <div class="col-6 col-md-3">
            <select class="form-select">
                <option value="">Activos e inactivos</option>
                <option>Solo activos</option>
                <option>Solo inactivos</option>
            </select>
        </div>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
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
            <tbody>
                @foreach ($insumos as $insumo)
                    <tr>
                        <td><code>{{ $insumo['sku'] }}</code></td>
                        <td>
                            @if ($insumo['color'])
                                <span class="d-inline-block rounded-circle border me-1" style="width:12px;height:12px;background:{{ $insumo['color'] }}"></span>
                            @endif
                            {{ $insumo['nombre'] }}
                        </td>
                        <td>{{ $insumo['categoria'] }}</td>
                        <td>{{ $insumo['unidad'] }}</td>
                        <td class="text-end">L {{ number_format($insumo['precio'], 2) }}</td>
                        <td>
                            @if ($insumo['creador'])
                                <span class="zf-chip">Sí</span>
                            @else
                                <span class="zf-chip zf-chip-gris">No</span>
                            @endif
                        </td>
                        <td>
                            <span class="zf-chip {{ $insumo['activo'] ? 'zf-chip-verde' : 'zf-chip-gris' }}">
                                {{ $insumo['activo'] ? 'Activo' : 'Inactivo' }}
                            </span>
                        </td>
                        <td class="text-end text-nowrap">
                            <button class="btn btn-sm btn-suave" data-bs-toggle="modal" data-bs-target="#modalInsumo" title="Editar" aria-label="Editar"><i class="bi bi-pencil"></i></button>
                            <button class="btn btn-sm btn-suave" title="Desactivar" aria-label="Desactivar"><i class="bi bi-slash-circle"></i></button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

{{-- Modal para crear o editar. En el Paso 8 se envía con Fetch. --}}
<div class="modal fade" id="modalInsumo" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form class="modal-content" id="formInsumo" enctype="multipart/form-data">
            <div class="modal-header">
                <h2 class="modal-title h5">Insumo</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body row g-3">
                <div class="col-md-4">
                    <label class="form-label">SKU</label>
                    <input type="text" name="sku" class="form-control" maxlength="30" required>
                </div>
                <div class="col-md-8">
                    <label class="form-label">Nombre</label>
                    <input type="text" name="nombre" class="form-control" maxlength="120" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Categoría</label>
                    {{-- En el Paso 8 las opciones salen de la base, nunca con id escritos a mano --}}
                    <select name="categoria_insumo_id" class="form-select" required>
                        <option value="">Seleccione…</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Unidad de medida</label>
                    <select name="unidad_medida_id" class="form-select" required>
                        <option value="">Seleccione…</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label">Descripción</label>
                    <textarea name="descripcion" class="form-control" rows="2"></textarea>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Precio componente (L)</label>
                    <input type="number" name="precio_componente" class="form-control" min="0" step="0.01" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Nombre del color</label>
                    <input type="text" name="color_nombre" class="form-control" maxlength="40">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Color</label>
                    <input type="color" name="color_hex" class="form-control form-control-color w-100">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Máximo por diseño</label>
                    <input type="number" name="max_por_diseno" class="form-control" min="1">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Foto (JPG, PNG o WEBP, máximo 4 MB)</label>
                    <input type="file" name="imagen" class="form-control" accept="image/jpeg,image/png,image/webp">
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
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-suave" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary">Guardar</button>
            </div>
        </form>
    </div>
</div>
@endsection
