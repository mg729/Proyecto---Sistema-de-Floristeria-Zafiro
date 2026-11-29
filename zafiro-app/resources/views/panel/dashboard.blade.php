@extends('layouts.admin')

@section('title', 'Dashboard · Floristería Zafiro')

@section('titulo', 'Resumen del negocio')
@section('subtitulo', 'Datos de ejemplo para el mockup')

@section('content')
    <x-alerta tipo="info" titulo="Vista de demostración">
        Los indicadores son datos de ejemplo del mockup. Se conectarán a las tablas de facturación, pedidos e
        inventario cuando los módulos de los otros integrantes estén integrados.
    </x-alerta>

    <div class="row g-4 mt-1">
        <div class="col-sm-6 col-xl-3">
            <div class="card zf-tarjeta zf-kpi p-3">
                <span class="text-muted small">Ventas totales (facturas emitidas)</span>
                <div class="zf-kpi-valor mt-2">L 48,250.00</div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card zf-tarjeta zf-kpi p-3">
                <span class="text-muted small">Pedidos del mes</span>
                <div class="zf-kpi-valor mt-2">62</div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card zf-tarjeta zf-kpi p-3">
                <span class="text-muted small">Entregas puntuales</span>
                <div class="zf-kpi-valor mt-2">91%</div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card zf-tarjeta zf-kpi p-3">
                <span class="text-muted small">Insumos con stock bajo</span>
                <div class="zf-kpi-valor mt-2">4</div>
            </div>
        </div>
    </div>

    <div class="row g-4 mt-1">
        <div class="col-xl-6">
            <x-tabla-admin titulo="Ocasiones más pedidas" :cabeceras="['Ocasión', 'Pedidos']">
                <tr><td>San Valentín</td><td>31</td></tr>
                <tr><td>Cumpleaños</td><td>27</td></tr>
                <tr><td>Aniversarios</td><td>18</td></tr>
                <tr><td>Bodas</td><td>12</td></tr>
                <tr><td>Condolencias</td><td>9</td></tr>
            </x-tabla-admin>
        </div>
        <div class="col-xl-6">
            <x-tabla-admin titulo="Flores más populares" :cabeceras="['Flor', 'Unidades']">
                <tr><td>Rosa roja</td><td>84</td></tr>
                <tr><td>Girasol</td><td>52</td></tr>
                <tr><td>Lirio</td><td>41</td></tr>
                <tr><td>Gerbera</td><td>33</td></tr>
                <tr><td>Tulipán</td><td>21</td></tr>
            </x-tabla-admin>
        </div>
    </div>

    <div class="row g-4 mt-1">
        <div class="col-xl-7">
            <x-tabla-admin titulo="Alertas de stock bajo" :cabeceras="['Insumo', 'Stock', 'Mínimo', 'Estado']">
                <tr><td>Rosa roja</td><td>12</td><td>20</td><td><x-estado-pedido estado="reponer" /></td></tr>
                <tr><td>Eucalipto</td><td>4</td><td>10</td><td><x-estado-pedido estado="reponer" /></td></tr>
                <tr><td>Canasta de mimbre</td><td>3</td><td>5</td><td><x-estado-pedido estado="reponer" /></td></tr>
                <tr><td>Globos de helio</td><td>5</td><td>5</td><td><x-estado-pedido estado="reponer" /></td></tr>
            </x-tabla-admin>
        </div>
        <div class="col-xl-5">
            <div class="card zf-tarjeta p-4 h-100">
                <h2 class="h5">Efectividad de entrega</h2>
                <div class="d-flex align-items-center gap-4">
                    <span class="zf-kpi-valor">91%</span>
                    <p class="text-muted mb-0">De los pedidos entregados este mes, 56 llegaron dentro del turno elegido.</p>
                </div>
                <button class="btn zf-boton-secundario btn-sm mt-4" type="button" data-bs-toggle="modal" data-bs-target="#zfModalDetalleEntrega">
                    Ver detalle
                </button>
            </div>
        </div>
    </div>

    <div class="mt-4">
        <x-tabla-admin titulo="Pedidos recientes" :cabeceras="['Código', 'Cliente', 'Entrega', 'Estado']">
            <tr><td>PED-000046</td><td>Ana Martínez</td><td>18 nov, Mañana</td><td><x-estado-pedido estado="pendiente" /></td></tr>
            <tr><td>PED-000044</td><td>Carla Rivera</td><td>17 nov, Tarde</td><td><x-estado-pedido estado="en_armado" /></td></tr>
            <tr><td>PED-000042</td><td>Marta Cruz</td><td>17 nov, Mañana</td><td><x-estado-pedido estado="listo" /></td></tr>
            <tr><td>PED-000041</td><td>Pedro Mejía</td><td>16 nov, Mañana</td><td><x-estado-pedido estado="en_ruta" /></td></tr>
            <tr><td>PED-000040</td><td>Elena Flores</td><td>15 nov, Tarde</td><td><x-estado-pedido estado="entregado" /></td></tr>
        </x-tabla-admin>
    </div>
@endsection

@section('modales')
    <x-modal id="zfModalDetalleEntrega" titulo="Detalle de entregas">
        <p class="mb-0">56 de 62 pedidos entregados llegaron dentro del turno elegido. Los 6 restantes se reportaron fuera de ventana.</p>
        <x-slot:pie>
            <button class="btn btn-secondary" type="button" data-bs-dismiss="modal">Cerrar</button>
        </x-slot:pie>
    </x-modal>
@endsection
