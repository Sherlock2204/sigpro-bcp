<?php

use App\Enums\EstadoSolicitud;
use App\Models\IndicadorSnapshot;
use App\Models\Solicitud;
use App\Models\SolicitudHistorial;
use App\Services\IndicadorService;
use Database\Seeders\DemoSeeder;

it('siembra entre 150 y 200 solicitudes sin fechas futuras, con historial válido e indicadores coherentes', function () {
    $this->seed(DemoSeeder::class);

    $total = Solicitud::count();
    expect($total)->toBeGreaterThanOrEqual(150);
    expect($total)->toBeLessThanOrEqual(200);

    // Ninguna fecha en el futuro
    $ahora = now()->addMinute();
    expect(Solicitud::where('fecha_registro', '>', $ahora)->count())->toBe(0);
    expect(Solicitud::whereNotNull('fecha_decision')->where('fecha_decision', '>', $ahora)->count())->toBe(0);
    expect(Solicitud::whereNotNull('fecha_desembolso')->where('fecha_desembolso', '>', $ahora)->count())->toBe(0);

    // Toda solicitud tiene una cadena de transiciones 100 % válida en solicitud_historial
    $historialesPorSol = SolicitudHistorial::query()
        ->orderBy('created_at')
        ->get()
        ->groupBy('solicitud_id');

    foreach (Solicitud::all(['id', 'estado']) as $sol) {
        $cadena = $historialesPorSol->get($sol->id);
        expect($cadena)->not->toBeNull();
        expect($cadena->first()->estado_anterior)->toBeNull();
        expect($cadena->first()->estado_nuevo)->toBe(EstadoSolicitud::Registrada->value);

        $prev = null;
        foreach ($cadena as $idx => $evento) {
            $nuevo = EstadoSolicitud::from($evento->estado_nuevo);
            if ($idx > 0) {
                expect($evento->estado_anterior)->toBe($prev->value);
                expect($prev->puedeTransicionarA($nuevo))->toBeTrue();
            }
            $prev = $nuevo;
        }

        expect($prev)->toBe($sol->estado);
    }

    // Snapshots poblados y mejora visible respecto a la línea base AS-IS
    expect(IndicadorSnapshot::count())->toBeGreaterThan(0);

    /** @var IndicadorService $service */
    $service = app(IndicadorService::class);
    $resumen = $service->obtenerResumenDesdeSnapshots();
    $porCod = collect($resumen['comparativa'])->keyBy('indicador');

    expect($porCod['tiempo_promedio_h']['valor_actual'])->toBeLessThan(72.0);
    expect($porCod['pct_en_plazo']['valor_actual'])->toBeGreaterThan(60.0);
    expect($porCod['pct_aprob_auto']['valor_actual'])->toBeGreaterThan(10.0);
    expect($porCod['tasa_abandono']['valor_actual'])->toBeLessThan(25.0);
});
