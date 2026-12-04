<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Integrante 1
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Admin\AutorizacionCaiController;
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

Route::middleware(['auth:sanctum', 'rol:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::apiResource('empleados', EmpleadoController::class)->except('destroy');
    Route::patch('/empleados/{empleado}/estado', [EmpleadoController::class, 'estado'])->whereNumber('empleado')->name('empleados.estado');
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



//  I5 - Inventario
Route::prefix('inventario')->middleware(['auth:sanctum', 'rol:admin'])->group(function () {
    Route::get('/alertas', [InventarioController::class, 'alertas']);
});

Route::get('/promociones/vigentes', [PromocionController::class, 'vigentes'])->middleware('throttle:60,1');
Route::get('/creador/catalogo', [CreadorController::class, 'catalogo'])->middleware('throttle:60,1');
Route::post('/creador/disenos', [CreadorController::class, 'guardar'])
    ->middleware(['auth:sanctum', 'cliente', 'throttle:20,1'])
    ->name('api.creador.disenos.store');

Route::middleware(['auth:sanctum', 'cliente'])->group(function () {
    Route::get('/fechas-especiales/proximas', [FechaEspecialController::class, 'proximas']);
});
