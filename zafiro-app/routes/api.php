<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Integrante 1
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Admin\EmpleadoController;
use App\Http\Controllers\Cuenta\PerfilController;
use App\Http\Controllers\Cuenta\DireccionController;

// Otros integrantes
use App\Http\Controllers\Admin\PromocionController;
use App\Http\Controllers\Cuenta\FechaEspecialController;
use App\Http\Controllers\CreadorController;

// Integrante 5
use App\Http\Controllers\Admin\CategoriaInsumoController;
use App\Http\Controllers\Admin\InsumoController;
use App\Http\Controllers\Admin\InventarioController;
use App\Http\Controllers\Admin\UnidadMedidaController;
use App\Http\Controllers\Taller\RepartidorController;
use App\Http\Controllers\Taller\TableroController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');


/**
 * ****** Integrante 1 ******
 *
 * Datos JSON para Fetch.
 */
Route::get('/correo-disponible', [AuthController::class, 'correoDisponible'])->middleware('throttle:30,1')->name('correo.disponible');

Route::middleware(['auth:sanctum', 'rol:admin'])->prefix('admin/empleados')->name('admin.empleados.')->group(function () {
    Route::get('/', [EmpleadoController::class, 'listar'])->name('listar');
    Route::post('/', [EmpleadoController::class, 'guardar'])->name('guardar');
    Route::get('/{empleado}', [EmpleadoController::class, 'mostrar'])->whereNumber('empleado')->name('mostrar');
    Route::put('/{empleado}', [EmpleadoController::class, 'actualizar'])->whereNumber('empleado')->name('actualizar');
    Route::patch('/{empleado}/estado', [EmpleadoController::class, 'cambiarEstado'])->whereNumber('empleado')->name('estado');
});

Route::middleware(['auth:sanctum', 'cliente'])->prefix('cuenta')->name('cuenta.')->group(function () {
    Route::put('/perfil', [PerfilController::class, 'actualizar'])->name('perfil.actualizar');
    Route::get('/direcciones', [DireccionController::class, 'listar'])->name('direcciones.listar');
    Route::post('/direcciones', [DireccionController::class, 'guardar'])->name('direcciones.guardar');
    Route::put('/direcciones/{direccion}', [DireccionController::class, 'actualizar'])->whereNumber('direccion')->name('direcciones.actualizar');
    Route::patch('/direcciones/{direccion}/principal', [DireccionController::class, 'hacerPrincipal'])->whereNumber('direccion')->name('direcciones.principal');
    Route::delete('/direcciones/{direccion}', [DireccionController::class, 'eliminar'])->whereNumber('direccion')->name('direcciones.eliminar');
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
});

// I5 - Entregas del repartidor
Route::middleware(['auth:sanctum', 'rol:admin,repartidor'])->prefix('repartidor')->name('api.repartidor.')->group(function () {
    Route::get('/entregas', [RepartidorController::class, 'index'])->name('entregas');
});
/** ==== Fin Integrante 5 ==== */

Route::get('/promociones/vigentes', [PromocionController::class, 'vigentes'])->middleware('throttle:60,1');
Route::get('/creador/catalogo', [CreadorController::class, 'catalogo'])->middleware('throttle:60,1');

Route::middleware(['auth:sanctum', 'cliente'])->group(function () {
    Route::get('/fechas-especiales/proximas', [FechaEspecialController::class, 'proximas']);
});
