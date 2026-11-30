<?php

use Illuminate\Support\Facades\Route;

// Integrante 1
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Admin\EmpleadoController;
use App\Http\Controllers\Cuenta\PerfilController;
use App\Http\Controllers\Cuenta\DireccionController;

// Integrante 2
use App\Http\Controllers\CatalogoController;
use App\Http\Controllers\InicioController;
use App\Http\Controllers\PanelController;

// Integrante 3
use App\Http\Controllers\Admin\CuponController;
use App\Http\Controllers\Admin\PromocionController;
use App\Http\Controllers\Admin\Modelo3dController;
use App\Http\Controllers\Admin\PlantillaTarjetaController;
use App\Http\Controllers\Cuenta\FechaEspecialController;

// Integrante 5
use App\Http\Controllers\Admin\CategoriaInsumoController;
use App\Http\Controllers\Admin\InsumoController;
use App\Http\Controllers\Admin\InventarioController;
use App\Http\Controllers\Admin\UnidadMedidaController;


/**
 * ****** Integrante 5 ******
 * 
 * Nota: No existe aun InventarioController
 * 
 */
// I5 - Inventario (administracion)
Route::prefix('admin')->name('admin.')
    ->middleware(['auth', 'rol:admin'])
    ->group(function () {
         // ->parameters(...) evita que Laravel arme el singular en ingles ({unidade})
        Route::resource('unidades', UnidadMedidaController::class)
            ->parameters(['unidades' => 'unidad'])
            ->except(['create', 'show', 'edit']);

        Route::resource('categorias-insumo', CategoriaInsumoController::class)
            ->parameters(['categorias-insumo' => 'categoria'])
            ->except(['create', 'show', 'edit']);

        Route::resource('insumos', InsumoController::class)
            ->parameters(['insumos' => 'insumo'])
            ->except(['create', 'show', 'edit']);

        Route::get('/inventario', [InventarioController::class, 'index'])->name('inventario.index');
        Route::patch('/inventario/{inventario}', [InventarioController::class, 'update'])->name('inventario.update');
    });

// I5 - Taller
Route::prefix('taller')->name('taller.')
    ->middleware(['auth', 'rol:admin,florista'])
    ->group(function () {
        Route::view('/tablero', 'taller.tablero.index')->name('tablero');
    });

// I5 - Repartidor
Route::prefix('repartidor')->name('repartidor.')
    ->middleware(['auth', 'rol:admin,repartidor'])
    ->group(function () {
        Route::view('/', 'taller.repartidor.index')->name('panel');
    });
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
Route::get('/panel', [PanelController::class, 'index'])->name('panel.dashboard');
/** ==== Fin Integrante 2 ==== */


/**
 * ****** Integrante 1 ******
 *
 * Acceso, registro y empleados
 */
// I1 - Pantalla 1.1: iniciar sesión y crear cuenta (solo sin sesión)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'mostrar'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.entrar');
    Route::post('/registro', [AuthController::class, 'registro'])->middleware('throttle:5,1')->name('registro');
});

// I1 - Fetch: revisa si el correo está disponible al registrarse
Route::get('/correo-disponible', [AuthController::class, 'correoDisponible'])->middleware('throttle:30,1')->name('correo.disponible');

// I1 - Cerrar sesión
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');


// I1 - Pantalla 1.3: empleados (solo administrador)
Route::middleware(['auth', 'rol:admin'])->prefix('admin/empleados')->name('admin.empleados.')->group(function () {
    Route::get('/', [EmpleadoController::class, 'index'])->name('index');
    Route::get('/listar', [EmpleadoController::class, 'listar'])->name('listar');
    Route::post('/', [EmpleadoController::class, 'guardar'])->name('guardar');
    Route::get('/{empleado}', [EmpleadoController::class, 'mostrar'])->whereNumber('empleado')->name('mostrar');
    Route::put('/{empleado}', [EmpleadoController::class, 'actualizar'])->whereNumber('empleado')->name('actualizar');
    Route::patch('/{empleado}/estado', [EmpleadoController::class, 'cambiarEstado'])->whereNumber('empleado')->name('estado');
});

// I1 - Pantalla 1.2: perfil y libreta de direcciones (solo clientes)
Route::middleware(['auth', 'cliente'])->prefix('cuenta')->name('cuenta.')->group(function () {
    Route::get('/perfil', [PerfilController::class, 'index'])->name('perfil');
    Route::put('/perfil', [PerfilController::class, 'actualizar'])->name('perfil.actualizar');
    Route::get('/direcciones', [DireccionController::class, 'listar'])->name('direcciones.listar');
    Route::post('/direcciones', [DireccionController::class, 'guardar'])->name('direcciones.guardar');
    Route::put('/direcciones/{direccion}', [DireccionController::class, 'actualizar'])->whereNumber('direccion')->name('direcciones.actualizar');
    Route::patch('/direcciones/{direccion}/principal', [DireccionController::class, 'hacerPrincipal'])->whereNumber('direccion')->name('direcciones.principal');
    Route::delete('/direcciones/{direccion}', [DireccionController::class, 'eliminar'])->whereNumber('direccion')->name('direcciones.eliminar');
});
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
/** ==== Fin Integrante 3 ==== */


/**
 * ****** Integrante 4 ******
 *
 * Carrito, agenda, pedidos y pago
 */
/** ==== Fin Integrante 4 ==== */