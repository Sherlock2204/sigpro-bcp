<?php

use App\Http\Controllers\ActividadController;
use App\Http\Controllers\AprobacionController;
use App\Http\Controllers\CanalDigitalController;
use App\Http\Controllers\CategoriaProcesoController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\DocumentoSolicitudController;
use App\Http\Controllers\IndicadorController;
use App\Http\Controllers\LineaBaseController;
use App\Http\Controllers\PanelController;
use App\Http\Controllers\ProcesoController;
use App\Http\Controllers\ProductoController;
use App\Http\Controllers\ReglaEvaluacionController;
use App\Http\Controllers\ReporteController;
use App\Http\Controllers\SolicitudController;
use App\Http\Controllers\UsuarioController;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;

Route::inertia('/', 'welcome', [
    'canRegister' => Features::enabled(Features::registration()),
])->name('home');

// Simulador público de canal digital (web / app móvil)
Route::get('canal-digital', [CanalDigitalController::class, 'index'])->name('canal-digital.index');
Route::post('canal-digital', [CanalDigitalController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('canal-digital.store');

Route::middleware(['auth', 'verified', 'activo'])->group(function () {
    Route::get('dashboard', PanelController::class)->name('dashboard');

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

    // Módulo 4: Solicitudes y Documentos
    Route::get('solicitudes', [SolicitudController::class, 'index'])->name('solicitudes.index');
    Route::get('solicitudes/create', [SolicitudController::class, 'create'])->name('solicitudes.create');
    Route::post('solicitudes', [SolicitudController::class, 'store'])->name('solicitudes.store');
    Route::get('solicitudes/{solicitud}', [SolicitudController::class, 'show'])->name('solicitudes.show');
    Route::post('solicitudes/{solicitud}/enviar', [SolicitudController::class, 'enviar'])->name('solicitudes.enviar');
    Route::post('solicitudes/{solicitud}/subsanar', [SolicitudController::class, 'subsanar'])->name('solicitudes.subsanar');
    Route::post('solicitudes/{solicitud}/desembolsar', [SolicitudController::class, 'desembolsar'])->name('solicitudes.desembolsar');
    Route::patch('solicitudes/{solicitud}/reasignar', [SolicitudController::class, 'reasignar'])->name('solicitudes.reasignar');

    Route::post('solicitudes/{solicitud}/documentos', [DocumentoSolicitudController::class, 'store'])
        ->name('solicitudes.documentos.store');
    Route::get('solicitudes/{solicitud}/documentos/{documento}', [DocumentoSolicitudController::class, 'descargar'])
        ->name('solicitudes.documentos.descargar');

    // Módulo 3: Actividades
    Route::get('actividades', [ActividadController::class, 'index'])->name('actividades.index');
    Route::post('actividades', [ActividadController::class, 'store'])->name('actividades.store');
    Route::patch('actividades/{actividad}/iniciar', [ActividadController::class, 'iniciar'])->name('actividades.iniciar');
    Route::patch('actividades/{actividad}/completar', [ActividadController::class, 'completar'])->name('actividades.completar');
    Route::patch('actividades/{actividad}/reasignar', [ActividadController::class, 'reasignar'])->name('actividades.reasignar');

    // Módulo 5: Aprobaciones y Motor de Reglas
    Route::get('aprobaciones', [AprobacionController::class, 'index'])->name('aprobaciones.index');
    Route::get('aprobaciones/{solicitud}', [AprobacionController::class, 'show'])->name('aprobaciones.show');
    Route::post('aprobaciones/{solicitud}/decidir', [AprobacionController::class, 'decidir'])->name('aprobaciones.decidir');

    Route::get('reglas', [ReglaEvaluacionController::class, 'index'])->name('reglas.index');
    Route::post('reglas', [ReglaEvaluacionController::class, 'store'])->name('reglas.store');
    Route::post('reglas/probar', [ReglaEvaluacionController::class, 'probar'])->name('reglas.probar');
    Route::put('reglas/{grupo}', [ReglaEvaluacionController::class, 'update'])->name('reglas.update');
    Route::patch('reglas/{grupo}/toggle', [ReglaEvaluacionController::class, 'toggle'])->name('reglas.toggle');
    Route::delete('reglas/{grupo}', [ReglaEvaluacionController::class, 'destroy'])->name('reglas.destroy');

    // Módulo 6: Indicadores y Líneas Base
    Route::get('indicadores', [IndicadorController::class, 'index'])->name('indicadores.index');
    Route::post('indicadores/recalcular', [IndicadorController::class, 'recalcular'])->name('indicadores.recalcular');
    Route::put('lineas-base/{lineaBase}', [LineaBaseController::class, 'update'])->name('lineas-base.update');

    // Módulo 7: Reportes (vista previa, PDF y Excel)
    Route::get('reportes', [ReporteController::class, 'index'])->name('reportes.index');
    Route::get('reportes/pdf', [ReporteController::class, 'pdf'])->name('reportes.pdf');
    Route::get('reportes/excel', [ReporteController::class, 'excel'])->name('reportes.excel');
});

require __DIR__.'/settings.php';
