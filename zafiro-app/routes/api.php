<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\PromocionController;
use App\Http\Controllers\Cuenta\FechaEspecialController;
use App\Http\Controllers\CreadorController;
use App\Http\Controllers\Admin\InventarioController; //Agregado por I5

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');


//  I5 - Inventario
Route::prefix('inventario')->middleware(['auth:sanctum', 'rol:admin'])->group(function () {
    Route::get('/alertas', [InventarioController::class, 'alertas']);
});

Route::get('/promociones/vigentes', [PromocionController::class, 'vigentes'])->middleware('throttle:60,1');
Route::get('/creador/catalogo', [CreadorController::class, 'catalogo'])->middleware('throttle:60,1');

Route::middleware(['auth:sanctum', 'cliente'])->group(function () {
    Route::get('/fechas-especiales/proximas', [FechaEspecialController::class, 'proximas']);
});
