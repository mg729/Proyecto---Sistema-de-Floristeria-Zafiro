<?php

use App\Http\Controllers\AuthController;
use App\Models\Arreglo;
use App\Models\Empresa;
use App\Models\Ocasion;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $arreglos = Arreglo::query()
        ->with([
            'imagenes' => fn ($q) => $q->orderBy('orden'),
            'formato',
            'ocasiones' => fn ($q) => $q->where('activo', true)->orderBy('orden'),
            'variantes' => fn ($q) => $q->where('activo', true),
        ])
        ->where('activo', true)
        ->orderByDesc('destacado')
        ->latest()
        ->take(6)
        ->get();

    $ocasionIds = $arreglos->flatMap->ocasiones->pluck('id')->unique();
    $ocasiones = Ocasion::where('activo', true)
        ->whereIn('id', $ocasionIds)
        ->orderBy('orden')
        ->get();

    $empresa = Empresa::where('activo', true)->first();

    return view('pages.inicio', compact('arreglos', 'ocasiones', 'empresa'));
})->name('inicio');

// acceso solo para quien no ha iniciado sesion
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'mostrar'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.entrar');
    Route::post('/registro', [AuthController::class, 'registro'])->middleware('throttle:5,1')->name('registro');
});

// vemos si el correo esta disponible al registrarse
Route::get('/correo-disponible', [AuthController::class, 'correoDisponible'])->middleware('throttle:30,1')->name('correo.disponible');

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::get('/catalogo', function () {
    $arreglos = Arreglo::query()
        ->with([
            'imagenes' => fn ($q) => $q->orderBy('orden'),
            'formato',
            'ocasiones' => fn ($q) => $q->where('activo', true)->orderBy('orden'),
            'variantes' => fn ($q) => $q->where('activo', true),
        ])
        ->where('activo', true)
        ->orderByDesc('destacado')
        ->latest()
        ->get();

    $ocasionIds = $arreglos->flatMap->ocasiones->pluck('id')->unique();
    $ocasiones = Ocasion::where('activo', true)
        ->whereIn('id', $ocasionIds)
        ->orderBy('orden')
        ->get();

    return view('pages.catalogo', compact('arreglos', 'ocasiones'));
})->name('catalogo');

Route::get('/panel', function () {
    return view('panel.dashboard');
})->name('panel.dashboard');