<?php

use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

//Http > Controllers > Admin
use App\Http\Controllers\Admin\CategoriaInsumoController;
use App\Http\Controllers\Admin\InsumoController;
use App\Http\Controllers\Admin\InventarioController;
use App\Http\Controllers\Admin\UnidadMedidaController;


// Queda comentado, no quiero eliminarlo. Por si es necesario
/*
Route::get('/', function () {
    return view('welcome');
});
*/

/**
 * ****** Integrante 5 ******
 * 
 * Nota: No existe aun InventarioController
 * 
 * Descomentar middleware para redirigir de nuevo al login
 */
// I5 - Inventario (administracion)
Route::prefix('admin')->name('admin.')
    ->middleware(['auth', 'rol:admin'])
    ->group(function () {
        // Por ahora son vistas. Despues se cambian por sus controladores
        Route::view('/insumos', 'taller.insumos.index')->name('insumos.index');
        Route::view('/inventario', 'taller.inventario.index')->name('inventario.index');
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

// acceso solo para quien no ha iniciado sesion
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'mostrar'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.entrar');
    Route::post('/registro', [AuthController::class, 'registro'])->middleware('throttle:5,1')->name('registro');
});

// vemos si el correo esta disponible al registrarse
Route::get('/correo-disponible', [AuthController::class, 'correoDisponible'])->middleware('throttle:30,1')->name('correo.disponible');

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
