<?php

use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// acceso solo para quien no ha iniciado sesion
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'mostrar'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.entrar');
    Route::post('/registro', [AuthController::class, 'registro'])->middleware('throttle:5,1')->name('registro');
});

// vemos si el correo esta disponible al registrarse
Route::get('/correo-disponible', [AuthController::class, 'correoDisponible'])->middleware('throttle:30,1')->name('correo.disponible');

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');