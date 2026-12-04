@extends('layouts.admin')

@section('title', 'Configuración fiscal · Floristería Zafiro')
@section('titulo', 'Configuración fiscal')
@section('subtitulo', 'Datos de la empresa, puntos de emisión y autorizaciones CAI del SAR')

@push('styles')
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/empleados.css') }}" rel="stylesheet">
    <link href="{{ asset('css/configuracion-fiscal.css') }}" rel="stylesheet">
@endpush

@section('content')
    <div id="configuracion-fiscal"
        data-url-empresa="{{ route('admin.empresa.actualizar') }}"
        data-url-logo="{{ route('admin.empresa.logo.eliminar') }}"
        data-logo="{{ $empresa->logo ? asset('storage/' . $empresa->logo) : '' }}"
        data-url-puntos="{{ route('admin.puntos.listar') }}"
        data-url-cai="{{ route('admin.cai.listar') }}">

        <div id="alerta-fiscal"></div>

        <section class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4">
                <h2 class="h5 fw-bold mb-1"><i class="bi bi-building me-2"></i>Datos de la empresa</h2>
                <p class="text-muted small mb-4">Así aparecen en el encabezado de cada factura.</p>

                <form id="form-empresa" novalidate>
                    <div class="row g-4">
                        <div class="col-lg-3 text-center">
                            <div class="cf-logo">
                                <img id="vista-logo" src="{{ $empresa->logo ? asset('storage/' . $empresa->logo) : '' }}" alt="Logo de la empresa" @class(['d-none' => ! $empresa->logo])>
                                <button type="button" id="sin-logo" @class(['cf-logo-vacio', 'd-none' => $empresa->logo])>
                                    <i class="bi bi-image"></i>
                                    Subir logo
                                    <small>JPG, PNG o WEBP · 4 MB</small>
                                </button>
                                <span class="cf-logo-pendiente d-none" id="logo-pendiente">Sin guardar</span>
                            </div>
                            <div id="acciones-logo" @class(['cf-logo-acciones', 'd-none' => ! $empresa->logo])>
                                <button type="button" class="emp-accion emp-accion--editar" id="btn-cambiar-logo">
                                    <i class="bi bi-arrow-repeat"></i> Cambiar
                                </button>
                                <button type="button" class="emp-accion emp-accion--desactivar" id="btn-quitar-logo">
                                    <i class="bi bi-trash"></i> Quitar
                                </button>
                            </div>
                            <input type="file" class="d-none" id="campo-logo" name="logo" accept="image/png,image/jpeg,image/webp">
                            <div class="invalid-feedback d-block" data-error="logo"></div>
                        </div>

                        <div class="col-lg-9">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label" for="campo-razon">Razón social</label>
                                    <input type="text" class="form-control" id="campo-razon" name="razon_social" maxlength="150" value="{{ $empresa->razon_social }}">
                                    <div class="invalid-feedback" data-error="razon_social"></div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="campo-comercial">Nombre comercial</label>
                                    <input type="text" class="form-control" id="campo-comercial" name="nombre_comercial" maxlength="150" value="{{ $empresa->nombre_comercial }}">
                                    <div class="invalid-feedback" data-error="nombre_comercial"></div>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" for="campo-rtn">RTN</label>
                                    <input type="text" class="form-control" id="campo-rtn" name="rtn" maxlength="14" inputmode="numeric" value="{{ $empresa->rtn }}">
                                    <div class="invalid-feedback" data-error="rtn"></div>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" for="campo-telefono">Teléfono</label>
                                    <input type="tel" class="form-control" id="campo-telefono" name="telefono" maxlength="8" inputmode="numeric" value="{{ $empresa->telefono }}">
                                    <div class="invalid-feedback" data-error="telefono"></div>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" for="campo-correo">Correo</label>
                                    <input type="email" class="form-control" id="campo-correo" name="correo" maxlength="150" value="{{ $empresa->correo }}">
                                    <div class="invalid-feedback" data-error="correo"></div>
                                </div>
                                <div class="col-12">
                                    <label class="form-label" for="campo-direccion">Dirección fiscal</label>
                                    <input type="text" class="form-control" id="campo-direccion" name="direccion_fiscal" maxlength="255" value="{{ $empresa->direccion_fiscal }}">
                                    <div class="invalid-feedback" data-error="direccion_fiscal"></div>
                                </div>
                                <div class="col-12 text-end">
                                    <button type="submit" class="emp-btn" id="btn-empresa">
                                        <span class="spinner-border spinner-border-sm d-none" aria-hidden="true"></span>
                                        <i class="bi bi-check2-circle"></i> Guardar datos
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </section>

        <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
            <div>
                <h2 class="h5 fw-bold mb-1"><i class="bi bi-shop me-2"></i>Puntos de emisión</h2>
                <p class="text-muted small mb-0">Cada caja que factura. Su código forma el número: <strong>001-001</strong>-01-00000001.</p>
            </div>
            <button type="button" class="emp-btn" id="btn-nuevo-punto">
                <i class="bi bi-plus-lg"></i> Nuevo punto
            </button>
        </div>

        <div class="emp-filtros cf-barra">
            <div class="emp-buscador">
                <i class="bi bi-search"></i>
                <input type="search" class="form-control" id="buscar-puntos" placeholder="Buscar por prefijo, sucursal o descripción" aria-label="Buscar por prefijo, sucursal o descripción">
            </div>
            <div class="cf-segmentos" role="group" aria-label="Filtrar por estado" data-segmentos="puntos">
                <button type="button" data-estado="" aria-pressed="true">Todos <span>0</span></button>
                <button type="button" data-estado="activo" aria-pressed="false">Activos <span>0</span></button>
                <button type="button" data-estado="inactivo" aria-pressed="false">Inactivos <span>0</span></button>
            </div>
        </div>

        <x-tabla-admin id="tabla-puntos" class="mb-4" :cabeceras="['Prefijo', 'Sucursal', 'Descripción', 'Estado', 'Acciones']">
            <tr>
                <td colspan="5" class="text-center text-muted py-4">Cargando puntos de emisión...</td>
            </tr>
        </x-tabla-admin>

        <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
            <div>
                <h2 class="h5 fw-bold mb-1"><i class="bi bi-patch-check me-2"></i>Autorizaciones CAI</h2>
                <p class="text-muted small mb-0">Se factura con el CAI vigente del punto. Al agotarse o vencer, registra uno nuevo.</p>
            </div>
            <button type="button" class="emp-btn" id="btn-nuevo-cai">
                <i class="bi bi-plus-lg"></i> Nuevo CAI
            </button>
        </div>

        <div class="emp-filtros cf-barra">
            <div class="emp-buscador">
                <i class="bi bi-search"></i>
                <input type="search" class="form-control" id="buscar-cai" placeholder="Buscar por CAI, prefijo, sucursal o punto" aria-label="Buscar por CAI, prefijo, sucursal o punto">
            </div>
            <div class="cf-segmentos" role="group" aria-label="Filtrar por estado" data-segmentos="cai">
                <button type="button" data-estado="" aria-pressed="true">Todos <span>0</span></button>
                <button type="button" data-estado="activo" aria-pressed="false">Activos <span>0</span></button>
                <button type="button" data-estado="inactivo" aria-pressed="false">Inactivos <span>0</span></button>
            </div>
        </div>

        <x-tabla-admin id="tabla-cai" :cabeceras="['Punto', 'CAI', 'Rango y uso', 'Vigencia', 'Estado', 'Acciones']">
            <tr>
                <td colspan="6" class="text-center text-muted py-4">Cargando autorizaciones...</td>
            </tr>
        </x-tabla-admin>
    </div>
@endsection

@section('modales')
    <x-modal id="modalPunto" titulo="Nuevo punto de emisión" tamano="">
        <form id="form-punto" novalidate>
            <div class="row g-3">
                <div class="col-md-8">
                    <label class="form-label" for="campo-punto-tienda">Sucursal</label>
                    <select class="form-select" id="campo-punto-tienda" name="tienda_id">
                        <option value="">Elige la sucursal</option>
                        @foreach ($tiendas as $tienda)
                            <option value="{{ $tienda->id }}">{{ $tienda->codigo_establecimiento }} · {{ $tienda->nombre }}</option>
                        @endforeach
                    </select>
                    <div class="invalid-feedback" data-error="tienda_id"></div>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="campo-punto-codigo">Código</label>
                    <input type="text" class="form-control" id="campo-punto-codigo" name="codigo" maxlength="3" inputmode="numeric" placeholder="001">
                    <div class="invalid-feedback" data-error="codigo"></div>
                </div>
                <div class="col-12">
                    <label class="form-label" for="campo-punto-descripcion">Descripción</label>
                    <input type="text" class="form-control" id="campo-punto-descripcion" name="descripcion" maxlength="100" placeholder="Caja principal">
                    <div class="invalid-feedback" data-error="descripcion"></div>
                    <div class="form-text" id="ayuda-punto" hidden>La sucursal y el código no cambian porque el CAI se autorizó para ese punto.</div>
                </div>
            </div>
        </form>

        <x-slot:pie>
            <button type="button" class="emp-btn-secundario" data-bs-dismiss="modal">Cancelar</button>
            <button type="submit" form="form-punto" class="emp-btn" id="btn-guardar-punto">
                <span class="spinner-border spinner-border-sm d-none" aria-hidden="true"></span>
                Guardar
            </button>
        </x-slot:pie>
    </x-modal>

    <x-modal id="modalCai" titulo="Nuevo CAI">
        <form id="form-cai" novalidate>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="campo-cai-punto">Punto de emisión</label>
                    <select class="form-select" id="campo-cai-punto" name="punto_emision_id"></select>
                    <div class="invalid-feedback" data-error="punto_emision_id"></div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="campo-cai">CAI</label>
                    <input type="text" class="form-control font-monospace text-uppercase" id="campo-cai" name="cai" maxlength="37" placeholder="XXXXXX-XXXXXX-XXXXXX-XXXXXX-XXXXXX-XX" autocomplete="off">
                    <div class="invalid-feedback" data-error="cai"></div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="campo-rango-inicial">Rango autorizado: desde</label>
                    <input type="number" class="form-control" id="campo-rango-inicial" name="rango_inicial" min="1" max="99999999" placeholder="1">
                    <div class="invalid-feedback" data-error="rango_inicial"></div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="campo-rango-final">Hasta</label>
                    <input type="number" class="form-control" id="campo-rango-final" name="rango_final" min="1" max="99999999" placeholder="5000">
                    <div class="invalid-feedback" data-error="rango_final"></div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="campo-fecha-autorizacion">Fecha de autorización</label>
                    <input type="date" class="form-control" id="campo-fecha-autorizacion" name="fecha_autorizacion" max="{{ now()->toDateString() }}">
                    <div class="invalid-feedback" data-error="fecha_autorizacion"></div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="campo-fecha-limite">Fecha límite de emisión</label>
                    <input type="date" class="form-control" id="campo-fecha-limite" name="fecha_limite_emision" min="{{ now()->toDateString() }}">
                    <div class="invalid-feedback" data-error="fecha_limite_emision"></div>
                </div>
            </div>
            <div class="form-text mt-3">Copia los datos tal como vienen en la resolución del SAR. Un CAI no se edita: si te equivocaste y aún no tiene facturas, elimínalo y regístralo de nuevo.</div>
        </form>

        <x-slot:pie>
            <button type="button" class="emp-btn-secundario" data-bs-dismiss="modal">Cancelar</button>
            <button type="submit" form="form-cai" class="emp-btn" id="btn-guardar-cai">
                <span class="spinner-border spinner-border-sm d-none" aria-hidden="true"></span>
                Registrar CAI
            </button>
        </x-slot:pie>
    </x-modal>
@endsection

@push('scripts')
    <script src="{{ asset('js/configuracion-fiscal.js') }}" defer></script>
@endpush