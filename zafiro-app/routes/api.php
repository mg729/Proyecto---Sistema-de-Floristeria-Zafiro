<?php

use App\Http\Controllers\Admin\ExcepcionAgendaController;
use App\Http\Controllers\Admin\MetodoPagoController;
use App\Http\Controllers\Admin\TurnoEntregaController;
use App\Http\Controllers\Admin\ZonaController;
use App\Http\Controllers\Api\AgendaController;
use App\Http\Controllers\Api\CarritoController;
use App\Http\Controllers\Api\CheckoutController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\PedidoAdminController;

// Integrante 1
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Admin\AutorizacionCaiController;
use App\Http\Controllers\Admin\ClienteController;
use App\Http\Controllers\Admin\EmpleadoController;
use App\Http\Controllers\Admin\EmpresaController;
use App\Http\Controllers\Admin\PuntoEmisionController;
use App\Http\Controllers\Cuenta\PerfilController;
use App\Http\Controllers\Cuenta\DireccionController;
use App\Http\Controllers\Cuenta\FotoPerfilController;
use App\Http\Controllers\Cuenta\HistorialPedidoController;
use App\Http\Controllers\FacturaController;

// Otros integrantes
use App\Http\Controllers\Admin\PromocionController;
use App\Http\Controllers\Cuenta\FechaEspecialController;
use App\Http\Controllers\CreadorController;

// Integrante 5
use App\Http\Controllers\Admin\CategoriaInsumoController;
use App\Http\Controllers\Admin\CompraInsumoController;
use App\Http\Controllers\Admin\InsumoController;
use App\Http\Controllers\Admin\InventarioController;
use App\Http\Controllers\Admin\KardexController;
use App\Http\Controllers\Admin\UnidadMedidaController;
use App\Http\Controllers\Taller\RepartidorController;
use App\Http\Controllers\Taller\TableroController;

// Integrante 2
use App\Http\Controllers\Admin\ProveedorController;
use App\Http\Controllers\Admin\OcasionController;
use App\Http\Controllers\Admin\FormatoArregloController;
use App\Http\Controllers\Admin\TamanoController;
use App\Http\Controllers\Admin\ArregloController;


Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

/**
 * ****** Integrante 1 ******
 *
 * Datos JSON para Fetch.
 */
Route::get('/correo-disponible', [AuthController::class, 'correoDisponible'])->middleware('throttle:30,1')->name('correo.disponible');

Route::middleware(['auth:sanctum', 'rol:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::apiResource('empleados', EmpleadoController::class)->except('destroy');
    Route::patch('/empleados/{empleado}/estado', [EmpleadoController::class, 'estado'])->whereNumber('empleado')->name('empleados.estado');
});

// I1 - Clientes: lista, clientes frecuentes y acceso (solo administrador)
Route::middleware(['auth:sanctum', 'rol:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::apiResource('clientes', ClienteController::class)->only('index');
    Route::patch('/clientes/{cliente}/estado', [ClienteController::class, 'estado'])->whereNumber('cliente')->name('clientes.estado');
});

Route::middleware(['auth:sanctum', 'cliente'])->prefix('cuenta')->name('cuenta.')->group(function () {
    Route::put('/perfil', [PerfilController::class, 'update'])->name('perfil.update');
    Route::put('/perfil/foto', [FotoPerfilController::class, 'update'])->name('perfil.foto.update');
    Route::delete('/perfil/foto', [FotoPerfilController::class, 'destroy'])->name('perfil.foto.destroy');
    Route::apiResource('direcciones', DireccionController::class)->except('show')->parameters(['direcciones' => 'direccion']);
    Route::patch('/direcciones/{direccion}/principal', [DireccionController::class, 'principal'])->whereNumber('direccion')->name('direcciones.principal');
    Route::apiResource('pedidos', HistorialPedidoController::class)->only(['index', 'show'])->middleware('throttle:60,1');
});

// I1 - Historial y anulación de facturas (solo administrador)
Route::middleware(['auth:sanctum', 'rol:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::apiResource('facturas', FacturaController::class)->only('index');
    Route::patch('/facturas/{factura}/anular', [FacturaController::class, 'anular'])->whereNumber('factura')->name('facturas.anular');
});

// I1 - Configuración fiscal: empresa, puntos de emisión y CAI (solo administrador)
Route::middleware(['auth:sanctum', 'rol:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::put('/empresa', [EmpresaController::class, 'update'])->name('empresa.update');
    Route::delete('/empresa/logo', [EmpresaController::class, 'quitarLogo'])->name('empresa.logo');

    Route::apiResource('puntos-emision', PuntoEmisionController::class)->only(['index', 'store', 'update'])->parameters(['puntos-emision' => 'punto']);
    Route::patch('/puntos-emision/{punto}/estado', [PuntoEmisionController::class, 'estado'])->whereNumber('punto')->name('puntos-emision.estado');

    Route::apiResource('cai', AutorizacionCaiController::class)->only(['index', 'store', 'destroy'])->parameters(['cai' => 'cai']);
    Route::patch('/cai/{cai}/estado', [AutorizacionCaiController::class, 'estado'])->whereNumber('cai')->name('cai.estado');
});
/** ==== Fin Integrante 1 ==== */

/**
 * ****** Integrante 5 ******
 *
 * Datos JSON para Fetch.
 */
// I5 - Unidades, categorías, insumos e inventario (solo administrador)
Route::middleware(['auth:sanctum', 'rol:admin'])->prefix('admin')->name('api.admin.')->group(function () {
    // ->parameters(...) evita que Laravel arme el singular en inglés ({unidade})
    Route::apiResource('unidades', UnidadMedidaController::class)
        ->parameters(['unidades' => 'unidad'])
        ->except(['show']);

    Route::apiResource('categorias-insumo', CategoriaInsumoController::class)
        ->parameters(['categorias-insumo' => 'categoria'])
        ->except(['show']);

    Route::apiResource('insumos', InsumoController::class)
        ->parameters(['insumos' => 'insumo'])
        ->except(['show']);

    Route::get('/inventario', [InventarioController::class, 'index'])->name('inventario.index');
    Route::patch('/inventario/{inventario}', [InventarioController::class, 'update'])
        ->whereNumber('inventario')
        ->name('inventario.update');

    // Lote vencido → merma (descuenta el lote y deja el movimiento en el kardex)
    Route::post('/inventario/lotes/{lote}/merma', [InventarioController::class, 'mermaVencido'])
        ->whereNumber('lote')
        ->name('inventario.lotes.merma');

    // Compras: registrar en borrador, luego recibir (crea lotes) o anular
    Route::get('/compras', [CompraInsumoController::class, 'index'])->name('compras.index');
    Route::post('/compras', [CompraInsumoController::class, 'store'])->name('compras.store');
    Route::patch('/compras/{compra}/estado', [CompraInsumoController::class, 'cambiarEstado'])
        ->whereNumber('compra')
        ->name('compras.estado');

    // Kardex (solo lectura)
    Route::get('/kardex', [KardexController::class, 'index'])->name('kardex.index');
});

// I5 - Alertas de inventario (las consume el dashboard del I2; la dirección no cambia)
Route::get('/inventario/alertas', [InventarioController::class, 'alertas'])
    ->middleware(['auth:sanctum', 'rol:admin'])
    ->name('api.inventario.alertas');

// I5 - Tablero del taller
Route::middleware(['auth:sanctum', 'rol:admin,florista'])->prefix('taller')->name('api.taller.')->group(function () {
    Route::get('/tablero', [TableroController::class, 'index'])->name('tablero');
    Route::get('/arreglos/{item}/receta', [TableroController::class, 'receta'])
        ->whereNumber('item')
        ->name('arreglos.receta');

    // Acciones del Kanban: asignar florista (solo admin) y mover pendiente → en_armado → listo
    Route::patch('/arreglos/{item}/florista', [TableroController::class, 'asignarFlorista'])
        ->whereNumber('item')
        ->name('arreglos.florista');
    Route::patch('/arreglos/{item}/estado', [TableroController::class, 'cambiarEstado'])
        ->whereNumber('item')
        ->name('arreglos.estado');

    // Retiro en tienda: el admin entrega el pedido (si es efectivo, se cobra y factura aquí)
    Route::patch('/pedidos/{pedido}/entrega-tienda', [TableroController::class, 'entregarEnTienda'])
        ->whereNumber('pedido')
        ->name('pedidos.entrega-tienda');
});

// I5 - Entregas del repartidor
Route::middleware(['auth:sanctum', 'rol:admin,repartidor'])->prefix('repartidor')->name('api.repartidor.')->group(function () {
    Route::get('/entregas', [RepartidorController::class, 'index'])->name('entregas');

    // Acciones del repartidor: salir a ruta y confirmar con foto (POST porque lleva archivo)
    Route::patch('/entregas/{entrega}/salida', [RepartidorController::class, 'salirARuta'])
        ->whereNumber('entrega')
        ->name('entregas.salida');
    Route::post('/entregas/{entrega}/confirmacion', [RepartidorController::class, 'confirmarEntrega'])
        ->whereNumber('entrega')
        ->name('entregas.confirmacion');
});
/** ==== Fin Integrante 5 ==== */


Route::get('/promociones/vigentes', [PromocionController::class, 'vigentes'])->middleware('throttle:60,1');
Route::get('/creador/catalogo', [CreadorController::class, 'catalogo'])->middleware('throttle:60,1');
Route::post('/creador/disenos', [CreadorController::class, 'guardar'])
    ->middleware(['auth:sanctum', 'cliente', 'throttle:20,1'])
    ->name('api.creador.disenos.store');

Route::middleware(['auth:sanctum', 'cliente'])->group(function () {
    Route::get('/fechas-especiales/proximas', [FechaEspecialController::class, 'proximas']);
});

// ****** Integrante 4 ******

// I4 - Administración: zonas y tarifas, turnos y cupos, excepciones de agenda, métodos de pago
Route::middleware(['auth:sanctum', 'rol:admin'])->prefix('admin')->name('api.admin.')->group(function () {
    Route::apiResource('zonas', ZonaController::class)
        ->parameters(['zonas' => 'zona'])->except(['show']);

    Route::apiResource('turnos', TurnoEntregaController::class)
        ->parameters(['turnos' => 'turno'])->except(['show']);

    Route::apiResource('excepciones', ExcepcionAgendaController::class)
        ->parameters(['excepciones' => 'excepcion'])->except(['show']);

    Route::apiResource('metodos-pago', MetodoPagoController::class)
        ->parameters(['metodos-pago' => 'metodoPago'])->only(['index', 'update']);

    Route::get('pedidos', [PedidoAdminController::class, 'index'])->name('pedidos.index');
    Route::patch('pedidos/{pedido}/cancelar', [PedidoAdminController::class, 'cancelar'])
        ->whereNumber('pedido')->name('pedidos.cancelar');
});

// I4 - Cliente: carrito, cupos de la agenda y checkout
Route::middleware(['auth:sanctum', 'cliente'])->name('api.')->group(function () {
    Route::get('/carrito', [CarritoController::class, 'index'])->name('carrito.index');
    Route::post('/carrito/items', [CarritoController::class, 'store'])->name('carrito.items.store');
    Route::patch('/carrito/items/{item}', [CarritoController::class, 'update'])->whereNumber('item')->name('carrito.items.update');
    Route::delete('/carrito/items/{item}', [CarritoController::class, 'destroy'])->whereNumber('item')->name('carrito.items.destroy');
    Route::post('/carrito/cupon', [CarritoController::class, 'aplicarCupon'])->name('carrito.cupon.store');
    Route::delete('/carrito/cupon', [CarritoController::class, 'quitarCupon'])->name('carrito.cupon.destroy');

    Route::get('/agenda/cupos', [AgendaController::class, 'cupos'])->name('agenda.cupos');

    Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('throttle:10,1')->name('checkout.store');
    Route::post('/pedidos/{pedido}/pagar', [CheckoutController::class, 'pagar'])
        ->whereNumber('pedido')
        ->middleware('throttle:10,1')
        ->name('pedidos.pagar');
});
// ==== Fin Integrante 4 ====

// **** INTEGRANTE 2 ****
Route::middleware(['auth:sanctum', 'rol:admin'])->prefix('admin')->name('api.admin.')->group(function () {
    Route::apiResource('proveedores', ProveedorController::class)
        ->parameters(['proveedores' => 'proveedor'])
        ->except(['destroy']);
    Route::patch('/proveedores/{proveedor}/estado', [ProveedorController::class, 'estado'])
        ->whereNumber('proveedor')
        ->name('proveedores.estado');

    Route::apiResource('ocasiones', OcasionController::class)
        ->parameters(['ocasiones' => 'ocasion'])
        ->except(['destroy']);
    Route::patch('/ocasiones/{ocasion}/estado', [OcasionController::class, 'estado'])
        ->whereNumber('ocasion')
        ->name('ocasiones.estado');

    Route::apiResource('formatos-arreglo', FormatoArregloController::class)
        ->parameters(['formatos-arreglo' => 'formato'])
        ->except(['destroy']);
    Route::patch('/formatos-arreglo/{formato}/estado', [FormatoArregloController::class, 'estado'])
        ->whereNumber('formato')
        ->name('formatos-arreglo.estado');

    Route::apiResource('tamanos', TamanoController::class)
        ->parameters(['tamanos' => 'tamano'])
        ->except(['destroy']);
    Route::patch('/tamanos/{tamano}/estado', [TamanoController::class, 'estado'])
        ->whereNumber('tamano')
        ->name('tamanos.estado');

    Route::apiResource('arreglos', ArregloController::class)
        ->parameters(['arreglos' => 'arreglo'])
        ->except(['destroy']);
    Route::patch('/arreglos/{arreglo}/estado', [ArregloController::class, 'estado'])
        ->whereNumber('arreglo')
        ->name('arreglos.estado');
});
