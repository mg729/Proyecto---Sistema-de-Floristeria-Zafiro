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

// Integrante 1
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Admin\EmpleadoController;
use App\Http\Controllers\Cuenta\PerfilController;
use App\Http\Controllers\Cuenta\DireccionController;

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
});
// ==== Fin Integrante 4 ====
