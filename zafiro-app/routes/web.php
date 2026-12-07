<?php

use App\Http\Controllers\Admin\ExcepcionAgendaController;
use App\Http\Controllers\Admin\MetodoPagoController;
use App\Http\Controllers\Admin\TurnoEntregaController;
use App\Http\Controllers\Admin\ZonaController;
use App\Http\Controllers\Cliente\CompraController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\PedidoAdminController;

// Integrante 1
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Admin\ClienteController;
use App\Http\Controllers\Admin\ConfiguracionFiscalController;
use App\Http\Controllers\Admin\EmpleadoController;
use App\Http\Controllers\Cuenta\HistorialPedidoController;
use App\Http\Controllers\Cuenta\PerfilController;
use App\Http\Controllers\FacturaController;

// Integrante 2
use App\Http\Controllers\CatalogoController;
use App\Http\Controllers\InicioController;
use App\Http\Controllers\PanelController;
use App\Http\Controllers\Admin\ProveedorController;
use App\Http\Controllers\Admin\OcasionController;
use App\Http\Controllers\Admin\TamanoController;
use App\Http\Controllers\Admin\FormatoArregloController;
use App\Http\Controllers\Admin\ArregloController;

// Integrante 3
use App\Http\Controllers\Admin\CuponController;
use App\Http\Controllers\Admin\PromocionController;
use App\Http\Controllers\Admin\Modelo3dController;
use App\Http\Controllers\Admin\PlantillaTarjetaController;
use App\Http\Controllers\Cuenta\FechaEspecialController;

// Integrante 5
use App\Http\Controllers\Admin\CategoriaInsumoController;
use App\Http\Controllers\Admin\CompraInsumoController;
use App\Http\Controllers\Admin\InsumoController;
use App\Http\Controllers\Admin\InventarioController;
use App\Http\Controllers\Admin\KardexController;
use App\Http\Controllers\Admin\UnidadMedidaController;
use App\Http\Controllers\Taller\RepartidorController;
use App\Http\Controllers\Taller\TableroController;


/**
 * ****** Integrante 5 ******
 *
 * Pantallas del taller e inventario (solo vistas; los datos van en api.php).
 */
// I5 - Inventario (administración)
Route::prefix('admin')->name('admin.')
    ->middleware(['auth', 'rol:admin'])
    ->group(function () {
        Route::get('/unidades', [UnidadMedidaController::class, 'pantalla'])->name('unidades.index');
        Route::get('/categorias-insumo', [CategoriaInsumoController::class, 'pantalla'])->name('categorias-insumo.index');
        Route::get('/insumos', [InsumoController::class, 'pantalla'])->name('insumos.index');
        Route::get('/inventario', [InventarioController::class, 'pantalla'])->name('inventario.index');
        Route::get('/proveedores', [ProveedorController::class, 'pantalla'])->name('proveedores.index'); // I2: lo agrego aqui para aprovechar el grupo
        Route::get('/compras', [CompraInsumoController::class, 'pantalla'])->name('compras.index');
        Route::get('/kardex', [KardexController::class, 'pantalla'])->name('kardex.index');
    });

// I5 - Pantalla 5.2: tablero del taller
Route::get('/taller/tablero', [TableroController::class, 'pantalla'])
    ->middleware(['auth', 'rol:admin,florista'])
    ->name('taller.tablero');

// I5 - Panel del repartidor
Route::get('/repartidor', [RepartidorController::class, 'pantalla'])
    ->middleware(['auth', 'rol:admin,repartidor'])
    ->name('repartidor.panel');
/** ==== Fin Integrante 5 ==== */

/**
 * ****** Integrante 2 ******
 *
 * Páginas públicas y panel del administrador
 */
// I2 - Inicio
Route::get('/', [InicioController::class, 'index'])->name('inicio');
Route::get('/inicio/categorias', [InicioController::class, 'categorias'])->name('inicio.categorias');

// I2 - Catálogo
Route::get('/catalogo', [CatalogoController::class, 'index'])->name('catalogo');

// I2 - Panel del administrador
Route::get('/panel', [PanelController::class, 'index'])->middleware(['auth', 'rol:admin'])->name('panel.dashboard');

// I2 - Catálogos administrables
Route::middleware(['auth', 'rol:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/ocasiones', [OcasionController::class, 'pantalla'])->name('ocasiones.index');
    Route::get('/formatos-arreglo', [FormatoArregloController::class, 'pantalla'])->name('formatos-arreglo.index');
    Route::get('/tamanos', [TamanoController::class, 'pantalla'])->name('tamanos.index');
    Route::get('/arreglos', [ArregloController::class, 'pantalla'])->name('arreglos.index');
});
/** ==== Fin Integrante 2 ==== */

/**
 * ****** Integrante 1 ******
 *
 * Pantallas de acceso, empleados y perfil.
 */
// I1 - Pantalla 1.1: iniciar sesión y crear cuenta (solo sin sesión)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'mostrar'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.entrar');
    Route::post('/registro', [AuthController::class, 'registro'])->middleware('throttle:5,1')->name('registro');
});

// I1 - Cerrar sesión
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// I1 - Pantalla 1.3: empleados (solo administrador)
Route::get('/admin/empleados', [EmpleadoController::class, 'vista'])->middleware(['auth', 'rol:admin'])->name('admin.empleados');

// I1 - Clientes: lista, clientes frecuentes y acceso (solo administrador)
Route::get('/admin/clientes', [ClienteController::class, 'vista'])->middleware(['auth', 'rol:admin'])->name('admin.clientes');

// I1 - Pantalla 1.2: perfil del cliente
Route::get('/cuenta/perfil', [PerfilController::class, 'show'])->middleware(['auth', 'cliente'])->name('cuenta.perfil');

// I1 - Pantalla 1.2: mis pedidos con su seguimiento (solo clientes)
Route::get('/cuenta/pedidos', [HistorialPedidoController::class, 'vista'])->middleware(['auth', 'cliente'])->name('cuenta.pedidos');

// I1 - Pantallas 6.1 y 6.2: ver, imprimir y tirilla de la factura
Route::get('/facturas/{factura}', [FacturaController::class, 'show'])->middleware('auth')->whereNumber('factura')->name('facturas.mostrar');

// I1 - Pantalla 6.3: historial de facturas (solo administrador)
Route::get('/admin/facturas', [FacturaController::class, 'vista'])->middleware(['auth', 'rol:admin'])->name('facturas.index');

// I1 - Configuración fiscal: empresa, puntos de emisión y CAI (solo administrador)
Route::get('/admin/configuracion-fiscal', [ConfiguracionFiscalController::class, 'index'])->middleware(['auth', 'rol:admin'])->name('admin.configuracion-fiscal');
/** ==== Fin Integrante 1 ==== */

/**
 * ****** Integrante 3 ******
 *
 * Promociones, cupones, modelos 3D, plantillas, fechas especiales y Creador
 */
// I3 - Administración (solo administrador)
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'rol:admin'])
    ->group(function () {
        Route::resource('cupones', CuponController::class)
            ->parameters(['cupones' => 'cupon'])->except(['create', 'show', 'edit']);

        Route::resource('promociones', PromocionController::class)
            ->parameters(['promociones' => 'promocion'])->except(['create', 'show', 'edit']);

        Route::resource('modelos-3d', Modelo3dController::class)
            ->parameters(['modelos-3d' => 'modelo3d'])->except(['create', 'show', 'edit']);

        Route::resource('plantillas', PlantillaTarjetaController::class)
            ->parameters(['plantillas' => 'plantilla'])->except(['create', 'show', 'edit']);
    });

// I3 - Cuenta del cliente: fechas especiales
Route::prefix('cuenta')
    ->name('cuenta.')
    ->middleware(['auth', 'cliente'])
    ->group(function () {
        Route::resource('fechas-especiales', FechaEspecialController::class)
            ->parameters(['fechas-especiales' => 'fecha'])->except(['create', 'show', 'edit']);
    });

// I3 - Creador 3D
Route::view('/creador', 'creador.index')->name('creador');
// Si el cliente no ha iniciado sesión, el login lo devuelve al creador (redirect()->intended)
Route::redirect('/creador/entrar', '/creador')->middleware('auth')->name('creador.entrar');
/** ==== Fin Integrante 3 ==== */

/**
 * ****** Integrante 4 ******
 *
 * Carrito, agenda, pedidos y pago
 */

// I4 - Administración de la agenda de entregas (solo administrador)
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'rol:admin'])
    ->group(function () {
        Route::get('/zonas', [ZonaController::class, 'pantalla'])->name('zonas.index');
        Route::get('/turnos', [TurnoEntregaController::class, 'pantalla'])->name('turnos.index');
        Route::get('/excepciones', [ExcepcionAgendaController::class, 'pantalla'])->name('excepciones.index');
        Route::get('/metodos-pago', [MetodoPagoController::class, 'pantalla'])->name('metodos-pago.index');
        Route::get('/pedidos', [PedidoAdminController::class, 'pantalla'])->name('pedidos.index');
    });

// I4 - Compra del cliente: carrito (4.1), checkout (4.2 y 4.3) y confirmación
Route::middleware(['auth', 'cliente'])->group(function () {
    Route::get('/carrito', [CompraController::class, 'carrito'])->name('carrito');
    Route::get('/checkout', [CompraController::class, 'checkout'])->name('checkout');
    Route::get('/pedido/{pedido}/confirmacion', [CompraController::class, 'confirmacion'])
        ->whereNumber('pedido')->name('pedido.confirmacion');
});
/** ==== Fin Integrante 4 ==== */
