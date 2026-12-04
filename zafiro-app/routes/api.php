<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Integrante 1
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Admin\ConfiguracionFiscalController;
use App\Http\Controllers\Admin\EmpleadoController;
use App\Http\Controllers\Cuenta\PerfilController;
use App\Http\Controllers\Cuenta\DireccionController;
use App\Http\Controllers\FacturaController;

// Otros integrantes
use App\Http\Controllers\Admin\PromocionController;
use App\Http\Controllers\Cuenta\FechaEspecialController;
use App\Http\Controllers\CreadorController;
use App\Http\Controllers\Admin\InventarioController; //Agregado por I5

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

// I1 - Historial y anulación de facturas (solo administrador)
Route::middleware(['auth:sanctum', 'rol:admin'])->prefix('admin/facturas')->name('admin.facturas.')->group(function () {
    Route::get('/', [FacturaController::class, 'listar'])->name('listar');
    Route::patch('/{factura}/anular', [FacturaController::class, 'anular'])->whereNumber('factura')->name('anular');
});

// I1 - Configuración fiscal: empresa, puntos de emisión y CAI (solo administrador)
Route::middleware(['auth:sanctum', 'rol:admin'])->prefix('admin')->name('admin.')->controller(ConfiguracionFiscalController::class)->group(function () {
    Route::put('/empresa', 'actualizarEmpresa')->name('empresa.actualizar');
    Route::delete('/empresa/logo', 'eliminarLogo')->name('empresa.logo.eliminar');
    Route::get('/puntos-emision', 'puntos')->name('puntos.listar');
    Route::post('/puntos-emision', 'guardarPunto')->name('puntos.guardar');
    Route::put('/puntos-emision/{punto}', 'actualizarPunto')->whereNumber('punto')->name('puntos.actualizar');
    Route::patch('/puntos-emision/{punto}/estado', 'cambiarEstadoPunto')->whereNumber('punto')->name('puntos.estado');
    Route::get('/cai', 'cais')->name('cai.listar');
    Route::post('/cai', 'guardarCai')->name('cai.guardar');
    Route::patch('/cai/{cai}/estado', 'cambiarEstadoCai')->whereNumber('cai')->name('cai.estado');
    Route::delete('/cai/{cai}', 'eliminarCai')->whereNumber('cai')->name('cai.eliminar');
});
/** ==== Fin Integrante 1 ==== */



//  I5 - Inventario
Route::prefix('inventario')->middleware(['auth:sanctum', 'rol:admin'])->group(function () {
    Route::get('/alertas', [InventarioController::class, 'alertas']);
});

Route::get('/promociones/vigentes', [PromocionController::class, 'vigentes'])->middleware('throttle:60,1');
Route::get('/creador/catalogo', [CreadorController::class, 'catalogo'])->middleware('throttle:60,1');

Route::middleware(['auth:sanctum', 'cliente'])->group(function () {
    Route::get('/fechas-especiales/proximas', [FechaEspecialController::class, 'proximas']);
});
