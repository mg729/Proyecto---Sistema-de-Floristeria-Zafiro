<?php

use Illuminate\Support\Facades\Route;

// Colocar los use de los controladores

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
    //->middleware(['auth', 'rol:admin'])
    ->group(function () {
        // Por ahora son vistas. Despues se cambian por sus controladores
        Route::view('/insumos', 'taller.insumos.index')->name('insumos.index');
        Route::view('/inventario', 'taller.inventario.index')->name('inventario.index');
    });

// I5 - Taller
Route::prefix('taller')->name('taller.')
    //->middleware(['auth', 'rol:admin,florista'])
    ->group(function () {
        Route::view('/tablero', 'taller.tablero.index')->name('tablero');
    });

// I5 - Repartidor
Route::prefix('repartidor')->name('repartidor.')
    //->middleware(['auth', 'rol:admin,repartidor'])
    ->group(function () {
        Route::view('/', 'taller.repartidor.index')->name('panel');
    });