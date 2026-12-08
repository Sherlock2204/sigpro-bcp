<?php

use App\Enums\Canal;
use App\Enums\EstadoSolicitud;
use App\Exceptions\TransicionInvalidaException;
use App\Models\Producto;
use App\Models\Solicitud;
use App\Models\SolicitudHistorial;
use App\Models\User;
use App\Services\SolicitudService;
use Database\Seeders\CatalogosSeeder;
use Database\Seeders\ProcesosSeeder;
use Database\Seeders\RolesPermisosSeeder;

beforeEach(function () {
    $this->seed([
        RolesPermisosSeeder::class,
        CatalogosSeeder::class,
        ProcesosSeeder::class,
    ]);
});

it('valida las transiciones permitidas y rechaza las inválidas sin alterar el historial', function (
    EstadoSolicitud $desde,
    EstadoSolicitud $hacia,
    bool $permitida,
) {
    expect($desde->puedeTransicionarA($hacia))->toBe($permitida);
})->with([
    'Registrada -> EnEvaluacion' => [EstadoSolicitud::Registrada, EstadoSolicitud::EnEvaluacion, true],
    'Registrada -> Observada' => [EstadoSolicitud::Registrada, EstadoSolicitud::Observada, true],
    'Registrada -> Desembolsada (inválida)' => [EstadoSolicitud::Registrada, EstadoSolicitud::Desembolsada, false],
    'EnEvaluacion -> Aprobada' => [EstadoSolicitud::EnEvaluacion, EstadoSolicitud::Aprobada, true],
    'EnEvaluacion -> Observada' => [EstadoSolicitud::EnEvaluacion, EstadoSolicitud::Observada, true],
    'EnEvaluacion -> Rechazada' => [EstadoSolicitud::EnEvaluacion, EstadoSolicitud::Rechazada, true],
    'EnEvaluacion -> Desembolsada (inválida)' => [EstadoSolicitud::EnEvaluacion, EstadoSolicitud::Desembolsada, false],
    'Observada -> Subsanada' => [EstadoSolicitud::Observada, EstadoSolicitud::Subsanada, true],
    'Observada -> Aprobada (inválida)' => [EstadoSolicitud::Observada, EstadoSolicitud::Aprobada, false],
    'Subsanada -> Aprobada' => [EstadoSolicitud::Subsanada, EstadoSolicitud::Aprobada, true],
    'Subsanada -> Observada' => [EstadoSolicitud::Subsanada, EstadoSolicitud::Observada, true],
    'Subsanada -> Rechazada' => [EstadoSolicitud::Subsanada, EstadoSolicitud::Rechazada, true],
    'Aprobada -> Desembolsada' => [EstadoSolicitud::Aprobada, EstadoSolicitud::Desembolsada, true],
    'Rechazada -> Aprobada (inválida)' => [EstadoSolicitud::Rechazada, EstadoSolicitud::Aprobada, false],
    'Desembolsada -> Observada (inválida)' => [EstadoSolicitud::Desembolsada, EstadoSolicitud::Observada, false],
]);

it('ejecuta el flujo completo de solicitud registrando historial y lanzando excepción en transición inválida', function () {
    $asesor = User::factory()->create(['activo' => true])->assignRole('Asesor de Agencia');
    $analista = User::factory()->create(['activo' => true])->assignRole('Analista de Riesgos');
    $producto = Producto::where('codigo', 'PRESTAMO_PERSONAL')->firstOrFail();

    /** @var SolicitudService $service */
    $service = app(SolicitudService::class);

    $solicitud = $service->registrar([
        'producto_id' => $producto->id,
        'canal' => Canal::Agencia->value,
        'monto' => 6000,
        'plazo_meses' => 24,
        'documentos_completos' => true,
        'cliente' => [
            'tipo_documento' => 'DNI',
            'documento' => '75551122',
            'nombres' => 'Pedro Gómez',
            'ingreso_mensual' => 4500,
            'score_crediticio' => 710,
        ],
    ], $asesor);

    expect($solicitud->codigo)->toMatch('/^SOL-\d{4}-0001$/');
    expect($solicitud->estado)->toBe(EstadoSolicitud::Registrada);
    expect($solicitud->historial)->toHaveCount(1);

    // Transición inválida no debe dejar rastro
    expect(fn () => $service->cambiarEstado($solicitud, EstadoSolicitud::Desembolsada, $asesor, 'Salto ilegal'))
        ->toThrow(TransicionInvalidaException::class);

    expect(SolicitudHistorial::where('solicitud_id', $solicitud->id)->count())->toBe(1);

    // Flujo completo: Registrada -> EnEvaluacion -> Observada -> Subsanada -> Aprobada -> Desembolsada
    $solicitud = $service->enviarAEvaluacion($solicitud, $asesor);
    expect($solicitud->estado)->toBe(EstadoSolicitud::EnEvaluacion);
    expect($solicitud->analista_id)->toBe($analista->id);

    $solicitud = $service->cambiarEstado($solicitud, EstadoSolicitud::Observada, $analista, 'Falta boleta del mes actual');
    expect($solicitud->estado)->toBe(EstadoSolicitud::Observada);

    $solicitud = $service->subsanar($solicitud, $asesor, 'Se adjuntó boleta del último mes.', [], true);
    expect($solicitud->estado)->toBe(EstadoSolicitud::Subsanada);

    $solicitud = $service->cambiarEstado($solicitud, EstadoSolicitud::Aprobada, $analista, 'Cumple evaluación de riesgos.');
    expect($solicitud->estado)->toBe(EstadoSolicitud::Aprobada);
    expect($solicitud->fecha_decision)->not->toBeNull();
    expect($solicitud->en_plazo)->toBeTrue();

    $solicitud = $service->desembolsar($solicitud, $asesor);
    expect($solicitud->estado)->toBe(EstadoSolicitud::Desembolsada);
    expect($solicitud->fecha_desembolso)->not->toBeNull();

    // 6 eventos de historial (1 registro + 5 transiciones)
    expect(SolicitudHistorial::where('solicitud_id', $solicitud->id)->count())->toBe(6);
});

it('permite ingresar una solicitud por el simulador público /canal-digital con protección anti-bots', function () {
    User::factory()->create(['activo' => true])->assignRole('Analista de Riesgos');
    $producto = Producto::where('codigo', 'PRESTAMO_PERSONAL')->firstOrFail();

    $this->get('/canal-digital')->assertOk();

    // Bot llena campo honeypot -> validación falla
    $this->post('/canal-digital', [
        'website' => 'https://spam.example',
        'canal' => 'movil',
        'tipo_documento' => 'DNI',
        'documento' => '76661111',
        'nombres' => 'Bot Spam',
        'ingreso_mensual' => 4000,
        'producto_id' => $producto->id,
        'monto' => 3000,
        'plazo_meses' => 12,
    ])->assertSessionHasErrors('website');

    // Solicitud legítima -> ingresa por SolicitudService
    $this->post('/canal-digital', [
        'website' => '',
        'canal' => 'movil',
        'tipo_documento' => 'DNI',
        'documento' => '76662222',
        'nombres' => 'Ana Digital',
        'ingreso_mensual' => 5000,
        'score_crediticio' => 760,
        'producto_id' => $producto->id,
        'monto' => 3500,
        'plazo_meses' => 18,
        'documentos_completos' => true,
    ])->assertRedirect('/canal-digital')
        ->assertSessionHas('confirmacion_digital');

    $solicitud = Solicitud::whereHas('cliente', fn ($q) => $q->where('documento', '76662222'))->first();
    expect($solicitud)->not->toBeNull();
    expect($solicitud->canal)->toBe(Canal::Movil);
    expect($solicitud->estado)->toBe(EstadoSolicitud::EnEvaluacion);
});
