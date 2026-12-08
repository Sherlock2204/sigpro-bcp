<?php

use App\Enums\Canal;
use App\Enums\DecisionAprobacion;
use App\Enums\EstadoSolicitud;
use App\Models\Aprobacion;
use App\Models\Cliente;
use App\Models\LineaBase;
use App\Models\Proceso;
use App\Models\Producto;
use App\Models\Solicitud;
use App\Models\User;
use App\Services\IndicadorService;
use Database\Seeders\CatalogosSeeder;
use Database\Seeders\LineasBaseSeeder;
use Database\Seeders\ProcesosSeeder;
use Database\Seeders\RolesPermisosSeeder;

beforeEach(function () {
    $this->seed([
        RolesPermisosSeeder::class,
        CatalogosSeeder::class,
        ProcesosSeeder::class,
        LineasBaseSeeder::class,
    ]);
});

it('calcula con exactitud los 5 indicadores y la mejora incluyendo el caso base igual a cero', function () {
    $analista = User::factory()->create(['activo' => true])->assignRole('Analista de Riesgos');
    $proceso = Proceso::where('codigo', 'MP-02')->firstOrFail();
    $producto = Producto::where('codigo', 'PRESTAMO_PERSONAL')->firstOrFail();
    $cliente = Cliente::create([
        'tipo_documento' => 'DNI',
        'documento' => '77112233',
        'nombres' => 'Cliente KPI',
        'ingreso_mensual' => '5000',
        'score_crediticio' => 750,
    ]);

    $ahora = now()->startOfHour();
    $this->travelTo($ahora);

    // 4 solicitudes registradas en el periodo:
    // S1: automática, decidida en 0h (en plazo)
    $s1 = Solicitud::create([
        'codigo' => 'SOL-2026-0001',
        'proceso_id' => $proceso->id,
        'cliente_id' => $cliente->id,
        'producto_id' => $producto->id,
        'canal' => Canal::Movil,
        'monto' => 3000,
        'plazo_meses' => 12,
        'estado' => EstadoSolicitud::Aprobada,
        'aprobacion_automatica' => true,
        'fecha_registro' => $ahora->copy()->subDays(5),
        'fecha_limite' => $ahora->copy()->subDays(3),
        'fecha_decision' => $ahora->copy()->subDays(5),
        'en_plazo' => true,
    ]);

    // S2: manual, decidida en 10h (en plazo)
    $s2 = Solicitud::create([
        'codigo' => 'SOL-2026-0002',
        'proceso_id' => $proceso->id,
        'cliente_id' => $cliente->id,
        'producto_id' => $producto->id,
        'canal' => Canal::Agencia,
        'analista_id' => $analista->id,
        'monto' => 8000,
        'plazo_meses' => 24,
        'estado' => EstadoSolicitud::Aprobada,
        'aprobacion_automatica' => false,
        'fecha_registro' => $ahora->copy()->subDays(4),
        'fecha_limite' => $ahora->copy()->subDays(2),
        'fecha_decision' => $ahora->copy()->subDays(4)->addHours(10),
        'en_plazo' => true,
    ]);

    // S3: manual, decidida en 50h (fuera de plazo)
    $s3 = Solicitud::create([
        'codigo' => 'SOL-2026-0003',
        'proceso_id' => $proceso->id,
        'cliente_id' => $cliente->id,
        'producto_id' => $producto->id,
        'canal' => Canal::Web,
        'analista_id' => $analista->id,
        'monto' => 12000,
        'plazo_meses' => 24,
        'estado' => EstadoSolicitud::Rechazada,
        'aprobacion_automatica' => false,
        'fecha_registro' => $ahora->copy()->subDays(6),
        'fecha_limite' => $ahora->copy()->subDays(4),
        'fecha_decision' => $ahora->copy()->subDays(6)->addHours(50),
        'en_plazo' => false,
    ]);

    // S4: observada hace 15 días (> 10 días -> abandonada)
    $s4 = Solicitud::create([
        'codigo' => 'SOL-2026-0004',
        'proceso_id' => $proceso->id,
        'cliente_id' => $cliente->id,
        'producto_id' => $producto->id,
        'canal' => Canal::Agencia,
        'monto' => 6000,
        'plazo_meses' => 12,
        'estado' => EstadoSolicitud::Observada,
        'aprobacion_automatica' => false,
        'fecha_registro' => $ahora->copy()->subDays(15),
        'fecha_limite' => $ahora->copy()->subDays(13),
    ]);

    // 2 decisiones manuales del mismo analista en el mismo día -> productividad = 2 / 1 = 2.0
    $diaDecision = $ahora->copy()->subDays(4)->setTime(14, 0);
    $ap1 = Aprobacion::create([
        'solicitud_id' => $s2->id,
        'usuario_id' => $analista->id,
        'origen' => 'manual',
        'decision' => DecisionAprobacion::Aprobar,
        'comentario' => 'Aprobación manual de prueba',
        'created_at' => $diaDecision,
    ]);
    $ap2 = Aprobacion::create([
        'solicitud_id' => $s3->id,
        'usuario_id' => $analista->id,
        'origen' => 'manual',
        'decision' => DecisionAprobacion::Rechazar,
        'comentario' => 'Rechazo manual de prueba',
        'created_at' => $diaDecision->copy()->addHour(),
    ]);

    /** @var IndicadorService $service */
    $service = app(IndicadorService::class);
    $metricas = $service->calcularMetricasSobreColecciones(
        collect([$s1, $s2, $s3, $s4]),
        collect([$s1, $s2, $s3]),
        collect([$ap1, $ap2]),
        $ahora->copy()->subDays(10),
    );

    // Tiempo promedio: (0 + 10 + 50) / 3 = 20.0 h
    expect($metricas['tiempo_promedio_h']['valor'])->toBe(20.0);
    // % en plazo: 2 / 3 = 66.67 %
    expect($metricas['pct_en_plazo']['valor'])->toBe(66.67);
    // Tasa de abandono: 1 / 4 = 25.0 %
    expect($metricas['tasa_abandono']['valor'])->toBe(25.0);
    // % aprobación automática: 1 / 3 = 33.33 %
    expect($metricas['pct_aprob_auto']['valor'])->toBe(33.33);
    // Productividad: 2 decisiones / 1 analista-día = 2.0
    expect($metricas['productividad_analista_dia']['valor'])->toBe(2.0);

    // Fórmula de mejora: tiempo 72 -> 18 h = -75 % (favorable)
    $mejoraTiempo = $service->calcularMejora(72.0, 18.0, 'menor_es_mejor', 'h');
    expect($mejoraTiempo['favorable'])->toBeTrue();
    expect($mejoraTiempo['mejora_texto'])->toBe('-75 %');

    // Caso base = 0 (aprobación automática 0 % -> 34 %) -> puntos porcentuales sin dividir por cero
    $mejoraAuto = $service->calcularMejora(0.0, 34.0, 'mayor_es_mejor', '%');
    expect($mejoraAuto['favorable'])->toBeTrue();
    expect($mejoraAuto['mejora_texto'])->toBe('+34 pp');
});

it('permite solo al Administrador editar líneas base', function () {
    $admin = User::factory()->create(['activo' => true])->assignRole('Administrador');
    $supervisor = User::factory()->create(['activo' => true])->assignRole('Supervisor');
    $linea = LineaBase::where('indicador', 'tiempo_promedio_h')->firstOrFail();

    $this->actingAs($supervisor)
        ->put("/lineas-base/{$linea->id}", ['valor' => 80, 'es_supuesto' => true])
        ->assertForbidden();

    $this->actingAs($admin)
        ->put("/lineas-base/{$linea->id}", [
            'valor' => 68.5,
            'fuente' => 'Ajuste académico validado',
            'es_supuesto' => true,
        ])
        ->assertRedirect();

    expect((float) $linea->fresh()->valor)->toBe(68.5);
});
