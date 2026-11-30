<?php

use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\CuponController;
use App\Http\Controllers\Admin\PromocionController;
use App\Http\Controllers\Admin\Modelo3dController;
use App\Http\Controllers\Admin\PlantillaTarjetaController;
use App\Http\Controllers\Cuenta\FechaEspecialController;

//Http > Controllers > Admin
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

Route::get('/', function() {
    return view('pages.inicio');
})->name('inicio');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'mostrar'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.entrar');
    Route::post('/registro', [AuthController::class, 'registro'])->middleware('throttle:5,1')->name('registro');
});

Route::get('/correo-disponible', [AuthController::class, 'correoDisponible'])->middleware('throttle:30,1')->name('correo.disponible');

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::get('/catalogo', function () {
    return view('pages.catalogo');
})->name('catalogo');

Route::get('/panel', function () {
    return view('panel.dashboard');
})->name('panel.dashboard');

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

Route::prefix('cuenta')
    ->name('cuenta.')
    ->middleware(['auth', 'cliente'])
    ->group(function () {
        Route::resource('fechas-especiales', FechaEspecialController::class)
            ->parameters(['fechas-especiales' => 'fecha'])->except(['create', 'show', 'edit']);
    });

Route::view('/creador', 'creador.index')->name('creador');
