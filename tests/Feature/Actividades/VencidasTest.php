<?php

use App\Enums\Canal;
use App\Enums\EstadoActividad;
use App\Enums\EstadoSolicitud;
use App\Enums\TipoActividad;
use App\Models\Actividad;
use App\Models\Producto;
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

it('genera actividades automáticamente por estado y detecta las vencidas al avanzar el tiempo', function () {
    $asesor = User::factory()->create(['activo' => true])->assignRole('Asesor de Agencia');
    $analista = User::factory()->create(['activo' => true])->assignRole('Analista de Riesgos');
    $supervisor = User::factory()->create(['activo' => true])->assignRole('Supervisor');
    $producto = Producto::where('codigo', 'TARJETA_CREDITO')->firstOrFail(); // SLA 24h

    $this->travelTo(now()->startOfHour());

    /** @var SolicitudService $service */
    $service = app(SolicitudService::class);
    $solicitud = $service->registrar([
        'producto_id' => $producto->id,
        'canal' => Canal::Agencia->value,
        'monto' => 4000,
        'plazo_meses' => 12,
        'documentos_completos' => true,
        'cliente' => [
            'tipo_documento' => 'DNI',
            'documento' => '73334444',
            'nombres' => 'Rosa Huertas',
            'ingreso_mensual' => 3800,
            'score_crediticio' => 690,
        ],
    ], $asesor);

    $solicitud = $service->enviarAEvaluacion($solicitud, $asesor);

    $actividadEvaluar = Actividad::where('solicitud_id', $solicitud->id)
        ->where('tipo', TipoActividad::Evaluar->value)
        ->firstOrFail();

    expect($actividadEvaluar->responsable_id)->toBe($analista->id);
    expect($actividadEvaluar->estaVencida())->toBeFalse();
    expect(Actividad::vencidas()->count())->toBe(0);

    // Avanzar 30 horas (> SLA 24h) -> ahora debe detectarse vencida
    $this->travel(30)->hours();

    expect($actividadEvaluar->fresh()->estaVencida())->toBeTrue();
    expect(Actividad::vencidas()->count())->toBe(1);

    // Analista inicia y completa su actividad
    $this->actingAs($analista)
        ->patch("/actividades/{$actividadEvaluar->id}/iniciar")
        ->assertRedirect();
    expect($actividadEvaluar->fresh()->estado)->toBe(EstadoActividad::EnProgreso);

    $this->actingAs($analista)
        ->patch("/actividades/{$actividadEvaluar->id}/completar", ['observacion' => 'Evaluación concluida'])
        ->assertRedirect();
    expect($actividadEvaluar->fresh()->estado)->toBe(EstadoActividad::Completada);
    expect(Actividad::vencidas()->count())->toBe(0);

    // Al aprobar se crea actividad Desembolsar para el asesor
    $service->cambiarEstado($solicitud, EstadoSolicitud::Aprobada, $analista, 'Aprobada tras análisis.');

    $actividadDesembolso = Actividad::where('solicitud_id', $solicitud->id)
        ->where('tipo', TipoActividad::Desembolsar->value)
        ->first();
    expect($actividadDesembolso)->not->toBeNull();
    expect($actividadDesembolso->responsable_id)->toBe($asesor->id);

    // Supervisor puede reasignar actividad
    $this->actingAs($supervisor)
        ->patch("/actividades/{$actividadDesembolso->id}/reasignar", [
            'responsable_id' => $supervisor->id,
            'fecha_limite' => now()->addHours(12)->toDateTimeString(),
        ])
        ->assertRedirect();
    expect($actividadDesembolso->fresh()->responsable_id)->toBe($supervisor->id);
});
