@extends('layouts.admin')

@section('title', 'Compras de insumos · Floristería Zafiro')
@section('titulo', 'Compras de insumos')
@section('subtitulo', 'Registre la compra; al recibir la mercadería se crean los lotes y sube el inventario.')

@push('styles')
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/taller.css') }}" rel="stylesheet">
@endpush

@section('content')
<div class="tl-pagina">

    <div class="tl-acciones">
        <div class="d-flex flex-wrap gap-2">
            <input type="search" id="filtroBuscar" class="form-control w-auto" placeholder="Buscar # de compra, factura, proveedor o insumo" aria-label="Buscar # de compra, factura, proveedor o insumo">
            <select id="filtroTienda" class="form-select w-auto" aria-label="Sucursal">
                <option value="">Todas las sucursales</option>
                @foreach ($tiendas as $tienda)
                    <option value="{{ $tienda->id }}">{{ $tienda->nombre }}</option>
                @endforeach
            </select>
            <select id="filtroEstado" class="form-select w-auto" aria-label="Estado">
                <option value="">Todos los estados</option>
                <option value="borrador">Por recibir</option>
                <option value="recibida">Recibida</option>
                <option value="anulada">Anulada</option>
            </select>
        </div>
        <button type="button" class="btn btn-primary" id="btnNuevaCompra">
            <i class="bi bi-plus-lg"></i> Nueva compra
        </button>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Fecha</th>
                        <th>Sucursal</th>
                        <th>Proveedor</th>
                        <th>Documento</th>
                        <th>Insumos</th>
                        <th class="text-end">Total</th>
                        <th>Estado</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                {{-- La dirección del estado lleva un 0 que compras.js cambia por el número de la compra --}}
                <tbody id="tablaCompras"
                       data-url="{{ route('api.admin.compras.index') }}"
                       data-estado="{{ route('api.admin.compras.estado', ['compra' => 0]) }}">
                    <tr><td colspan="9" class="text-center py-4">Cargando…</td></tr>
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal: nueva compra con una o varias líneas de insumos --}}
    <div class="modal fade" id="modalCompra" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <form class="modal-content" id="formCompra" novalidate>
                <div class="modal-header">
                    <h2 class="modal-title h5">Nueva compra</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label" for="compraTienda">Sucursal</label>
                            <select id="compraTienda" name="tienda_id" class="form-select" required>
                                <option value="">Seleccione…</option>
                                @foreach ($tiendas as $tienda)
                                    <option value="{{ $tienda->id }}">{{ $tienda->nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="compraProveedor">Proveedor</label>
                            <select id="compraProveedor" name="proveedor_id" class="form-select" required>
                                <option value="">Seleccione…</option>
                                @foreach ($proveedores as $proveedor)
                                    <option value="{{ $proveedor->id }}">{{ $proveedor->nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            {{-- El número lo pone el proveedor en su factura (formato SAR); aquí solo se copia --}}
                            <label class="form-label" for="compraDocumento">N.º de factura del proveedor (opcional)</label>
                            <input type="text" id="compraDocumento" name="numero_documento" class="form-control" maxlength="40" placeholder="000-001-01-00001234">
                            <div class="form-text">Déjelo vacío si el proveedor no entregó factura.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="compraFecha">Fecha de compra</label>
                            <input type="date" id="compraFecha" name="fecha_compra" class="form-control" required>
                        </div>
                    </div>

                    <h3 class="h6">Insumos</h3>
                    <div id="lineas"></div>
                    <button type="button" class="btn btn-sm btn-suave mt-2" id="btnAgregarLinea">
                        <i class="bi bi-plus"></i> Agregar insumo
                    </button>

                    <div class="mt-3">
                        <label class="form-label" for="compraObservaciones">Observaciones</label>
                        <input type="text" id="compraObservaciones" name="observaciones" class="form-control" maxlength="255">
                    </div>
                    <p class="text-end mt-3 mb-0">Subtotal: <strong id="compraSubtotal">L 0.00</strong> · ISV 15 % incluido al guardar</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-suave" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar compra</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Plantilla de una línea; compras.js la copia por cada insumo --}}
    <template id="plantillaLinea">
        <div class="row g-2 align-items-start mb-2" data-linea>
            <div class="col-md-6">
                <select class="form-select" data-campo="insumo_id" aria-label="Insumo" required>
                    <option value="">Insumo…</option>
                    @foreach ($insumos as $insumo)
                        <option value="{{ $insumo->id }}" data-costo="{{ $ultimosCostos[$insumo->id] ?? '' }}">{{ $insumo->nombre }} ({{ $insumo->unidadMedida?->abreviatura }})</option>
                    @endforeach
                </select>
            </div>
            <div class="col-5 col-md-2">
                <input type="number" class="form-control" data-campo="cantidad" min="0.01" step="0.01" placeholder="Cantidad" aria-label="Cantidad" required>
            </div>
            <div class="col-5 col-md-3">
                <input type="number" class="form-control" data-campo="costo_unitario" min="0" step="0.01" placeholder="Costo unitario" aria-label="Costo unitario" required>
            </div>
            <div class="col-2 col-md-1 text-end">
                <button type="button" class="btn btn-sm btn-suave" data-quitar aria-label="Quitar línea"><i class="bi bi-x-lg"></i></button>
            </div>
        </div>
    </template>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/taller/utilidades.js') }}"></script>
    <script src="{{ asset('js/taller/compras.js') }}"></script>
@endpush
