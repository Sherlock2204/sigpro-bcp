<?php

use App\Http\Controllers\CategoriaProcesoController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\ProcesoController;
use App\Http\Controllers\ProductoController;
use App\Http\Controllers\UsuarioController;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;

Route::inertia('/', 'welcome', [
    'canRegister' => Features::enabled(Features::registration()),
])->name('home');

Route::middleware(['auth', 'verified', 'activo'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');

    // Módulo 1: Usuarios
    Route::resource('usuarios', UsuarioController::class)->except(['show', 'destroy']);
    Route::patch('usuarios/{usuario}/activar', [UsuarioController::class, 'toggleActive'])
        ->name('usuarios.toggle-active');

    // Módulo 2: Procesos, Pasos y Categorías
    Route::resource('procesos', ProcesoController::class);
    Route::get('procesos/{proceso}/documento', [ProcesoController::class, 'descargarDocumento'])
        ->name('procesos.documento');
    Route::post('procesos/{proceso}/pasos', [ProcesoController::class, 'storePaso'])
        ->name('procesos.pasos.store');
    Route::put('procesos/{proceso}/pasos/{paso}', [ProcesoController::class, 'updatePaso'])
        ->name('procesos.pasos.update');
    Route::delete('procesos/{proceso}/pasos/{paso}', [ProcesoController::class, 'destroyPaso'])
        ->name('procesos.pasos.destroy');

    Route::get('categorias', [CategoriaProcesoController::class, 'index'])->name('categorias.index');
    Route::post('categorias', [CategoriaProcesoController::class, 'store'])->name('categorias.store');
    Route::put('categorias/{categoria}', [CategoriaProcesoController::class, 'update'])->name('categorias.update');
    Route::delete('categorias/{categoria}', [CategoriaProcesoController::class, 'destroy'])->name('categorias.destroy');

    // Catálogo de Productos Crediticios
    Route::get('productos', [ProductoController::class, 'index'])->name('productos.index');
    Route::post('productos', [ProductoController::class, 'store'])->name('productos.store');
    Route::put('productos/{producto}', [ProductoController::class, 'update'])->name('productos.update');
    Route::patch('productos/{producto}/activar', [ProductoController::class, 'toggleActive'])
        ->name('productos.toggle-active');

    // Maestro Único de Clientes (MDM)
    Route::get('clientes/buscar', [ClienteController::class, 'buscar'])->name('clientes.buscar');
    Route::resource('clientes', ClienteController::class)->except(['show', 'destroy']);
});

require __DIR__.'/settings.php';
