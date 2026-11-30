<?php

use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\CuponController;
use App\Http\Controllers\Admin\PromocionController;
use App\Http\Controllers\Admin\Modelo3dController;
use App\Http\Controllers\Admin\PlantillaTarjetaController;
use App\Http\Controllers\Cuenta\FechaEspecialController;
use App\Http\Controllers\Admin\EmpleadoController;

Route::get('/', function () {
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

Route::middleware(['auth', 'rol:admin'])->prefix('admin/empleados')->name('admin.empleados.')->group(function () {
    Route::get('/', [EmpleadoController::class, 'index'])->name('index');
    Route::get('/listar', [EmpleadoController::class, 'listar'])->name('listar');
    Route::post('/', [EmpleadoController::class, 'guardar'])->name('guardar');
    Route::get('/{empleado}', [EmpleadoController::class, 'mostrar'])->whereNumber('empleado')->name('mostrar');
    Route::put('/{empleado}', [EmpleadoController::class, 'actualizar'])->whereNumber('empleado')->name('actualizar');
    Route::patch('/{empleado}/estado', [EmpleadoController::class, 'cambiarEstado'])->whereNumber('empleado')->name('estado');
});