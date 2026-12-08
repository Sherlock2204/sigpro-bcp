<?php

use App\Enums\Canal;
use App\Enums\EstadoSolicitud;
use App\Enums\ResultadoMotor;
use App\Models\Aprobacion;
use App\Models\Producto;
use App\Models\ReglaEvaluacion;
use App\Models\Solicitud;
use App\Models\SolicitudHistorial;
use App\Models\User;
use App\Services\SolicitudService;
use Database\Seeders\CatalogosSeeder;
use Database\Seeders\ProcesosSeeder;
use Database\Seeders\ReglasSeeder;
use Database\Seeders\RolesPermisosSeeder;

beforeEach(function () {
    $this->seed([
        RolesPermisosSeeder::class,
        CatalogosSeeder::class,
        ProcesosSeeder::class,
        ReglasSeeder::class,
    ]);
});

it('aprueba automáticamente una solicitud simple de bajo riesgo sin intervención humana (R04)', function () {
    $asesor = User::factory()->create(['activo' => true])->assignRole('Asesor de Agencia');
    $producto = Producto::where('codigo', 'PRESTAMO_PERSONAL')->firstOrFail();

    /** @var SolicitudService $service */
    $service = app(SolicitudService::class);
    $solicitud = $service->registrar([
        'producto_id' => $producto->id,
        'canal' => Canal::Movil->value,
        'monto' => 3000,
        'plazo_meses' => 12,
        'documentos_completos' => true,
        'cliente' => [
            'tipo_documento' => 'DNI',
            'documento' => '78110001',
            'nombres' => 'Cliente Bajo Riesgo',
            'ingreso_mensual' => 5000,
            'score_crediticio' => 760,
        ],
    ], $asesor);

    $res = $service->procesarConMotor($solicitud, $asesor);

    expect($res->estado)->toBe(EstadoSolicitud::Aprobada);
    expect($res->aprobacion_automatica)->toBeTrue();
    expect($res->resultado_motor)->toBe(ResultadoMotor::AprobacionAutomatica);
    expect($res->en_plazo)->toBeTrue();

    // Aprobación registrada con origen = motor
    $aprob = Aprobacion::where('solicitud_id', $res->id)->first();
    expect($aprob)->not->toBeNull();
    expect($aprob->origen)->toBe('motor');
    expect($aprob->usuario_id)->toBeNull();

    // Cadena válida en historial: Registrada -> EnEvaluacion -> Aprobada
    $estados = SolicitudHistorial::where('solicitud_id', $res->id)
        ->orderBy('created_at')
        ->pluck('estado_nuevo')
        ->all();
    expect($estados)->toBe([
        EstadoSolicitud::Registrada->value,
        EstadoSolicitud::EnEvaluacion->value,
        EstadoSolicitud::Aprobada->value,
    ]);
});

it('observa por documentos incompletos respetando prioridad sobre aprobación automática (R01 > R04)', function () {
    $asesor = User::factory()->create(['activo' => true])->assignRole('Asesor de Agencia');
    $producto = Producto::where('codigo', 'PRESTAMO_PERSONAL')->firstOrFail();

    /** @var SolicitudService $service */
    $service = app(SolicitudService::class);
    $solicitud = $service->registrar([
        'producto_id' => $producto->id,
        'canal' => Canal::Agencia->value,
        'monto' => 3000,
        'plazo_meses' => 12,
        'documentos_completos' => false,
        'cliente' => [
            'tipo_documento' => 'DNI',
            'documento' => '78110002',
            'nombres' => 'Cliente Incompleto',
            'ingreso_mensual' => 5000,
            'score_crediticio' => 800,
        ],
    ], $asesor);

    $res = $service->procesarConMotor($solicitud, $asesor);

    expect($res->estado)->toBe(EstadoSolicitud::Observada);
    expect($res->resultado_motor)->toBe(ResultadoMotor::Observar);
    expect($res->aprobacion_automatica)->toBeFalse();
});

it('deriva montos mayores a 20,000 al analista senior (R02) y aplica reevaluación al subsanar', function () {
    $asesor = User::factory()->create(['activo' => true])->assignRole('Asesor de Agencia');
    $analistaNormal = User::factory()->create(['activo' => true])->assignRole('Analista de Riesgos');
    $senior = User::factory()->create(['activo' => true])->assignRole('Analista de Riesgos');
    $senior->givePermissionTo('aprobaciones.monto_alto');
    $vehicular = Producto::where('codigo', 'CREDITO_VEHICULAR')->firstOrFail();

    /** @var SolicitudService $service */
    $service = app(SolicitudService::class);

    // Escenario directo: documentos completos -> R02 -> Senior
    $s1 = $service->registrar([
        'producto_id' => $vehicular->id,
        'canal' => Canal::Agencia->value,
        'monto' => 25000,
        'plazo_meses' => 48,
        'documentos_completos' => true,
        'cliente' => [
            'tipo_documento' => 'DNI',
            'documento' => '78110003',
            'nombres' => 'Cliente Vehicular',
            'ingreso_mensual' => 9000,
            'score_crediticio' => 740,
        ],
    ], $asesor);

    $s1 = $service->procesarConMotor($s1, $asesor);
    expect($s1->estado)->toBe(EstadoSolicitud::EnEvaluacion);
    expect($s1->resultado_motor)->toBe(ResultadoMotor::DerivarSenior);
    expect($s1->requiere_senior)->toBeTrue();
    expect($s1->analista_id)->toBe($senior->id);
    expect($s1->analista_id)->not->toBe($analistaNormal->id);

    // Escenario demo §17: S/ 28,000 sin proforma -> R01 Observada -> Asesor subsana -> llega al Senior
    $s2 = $service->registrar([
        'producto_id' => $vehicular->id,
        'canal' => Canal::Agencia->value,
        'monto' => 28000,
        'plazo_meses' => 48,
        'documentos_completos' => false,
        'cliente' => [
            'tipo_documento' => 'DNI',
            'documento' => '78110004',
            'nombres' => 'Cliente Vehicular Subsanado',
            'ingreso_mensual' => 9500,
            'score_crediticio' => 730,
        ],
    ], $asesor);

    $s2 = $service->procesarConMotor($s2, $asesor);
    expect($s2->estado)->toBe(EstadoSolicitud::Observada);

    $s2 = $service->subsanar($s2, $asesor, 'Se adjunta proforma oficial del concesionario.', [], true);
    expect($s2->estado)->toBe(EstadoSolicitud::Subsanada);
    expect($s2->requiere_senior)->toBeTrue();
    expect($s2->analista_id)->toBe($senior->id);
});

it('ignora reglas inactivas (R05) y permite al Administrador activarlas y probar el motor', function () {
    $admin = User::factory()->create(['activo' => true])->assignRole('Administrador');
    $analista = User::factory()->create(['activo' => true])->assignRole('Analista de Riesgos');

    // Analista no puede administrar reglas
    $this->actingAs($analista)->get('/reglas')->assertForbidden();

    $contextoEjemplo = [
        'monto' => 8000,
        'score_crediticio' => 780,
        'documentos_completos' => true,
        'ratio_cuota_ingreso' => 0.25,
        'plazo_meses' => 24,
        'canal' => 'web',
        'producto' => 'PRESTAMO_PERSONAL',
    ];

    // Con R05 inactiva -> cae a evaluación manual por defecto
    $this->actingAs($admin)
        ->postJson('/reglas/probar', $contextoEjemplo)
        ->assertOk()
        ->assertJsonPath('resultado', ResultadoMotor::EvaluacionManual->value);

    // Activar R05 desde el controlador
    $this->actingAs($admin)
        ->patch('/reglas/R05/toggle')
        ->assertRedirect();

    expect(ReglaEvaluacion::where('grupo', 'R05')->first()->activa)->toBeTrue();

    // Ahora el mismo contexto dispara R05 (grupo AND) -> APROBACION_AUTOMATICA
    $this->actingAs($admin)
        ->postJson('/reglas/probar', $contextoEjemplo)
        ->assertOk()
        ->assertJsonPath('resultado', ResultadoMotor::AprobacionAutomatica->value)
        ->assertJsonPath('regla_ganadora.grupo', 'R05');

    // Si falla una sola condición del grupo AND (ratio > 0.40), ya no aplica R05
    $this->actingAs($admin)
        ->postJson('/reglas/probar', [...$contextoEjemplo, 'ratio_cuota_ingreso' => 0.55])
        ->assertOk()
        ->assertJsonPath('resultado', ResultadoMotor::EvaluacionManual->value);
});

it('aprueba automáticamente al enviar por /canal-digital cuando cumple R04', function () {
    $producto = Producto::where('codigo', 'PRESTAMO_PERSONAL')->firstOrFail();

    $this->post('/canal-digital', [
        'website' => '',
        'canal' => 'movil',
        'tipo_documento' => 'DNI',
        'documento' => '78110099',
        'nombres' => 'Cliente Móvil Express',
        'ingreso_mensual' => 6000,
        'score_crediticio' => 770,
        'producto_id' => $producto->id,
        'monto' => 3000,
        'plazo_meses' => 12,
        'documentos_completos' => true,
    ])->assertRedirect('/canal-digital');

    $solicitud = Solicitud::whereHas('cliente', fn ($q) => $q->where('documento', '78110099'))->firstOrFail();
    expect($solicitud->estado)->toBe(EstadoSolicitud::Aprobada);
    expect($solicitud->aprobacion_automatica)->toBeTrue();
});
