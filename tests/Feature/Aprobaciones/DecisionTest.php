<?php

use App\Enums\Canal;
use App\Enums\DecisionAprobacion;
use App\Enums\EstadoSolicitud;
use App\Exceptions\TransicionInvalidaException;
use App\Models\Aprobacion;
use App\Models\Producto;
use App\Models\User;
use App\Services\AprobacionService;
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

it('exige comentario obligatorio y motivo al rechazar, y aplica control de roles y monto alto', function () {
    $admin = User::factory()->create(['activo' => true])->assignRole('Administrador');
    $asesor = User::factory()->create(['activo' => true])->assignRole('Asesor de Agencia');
    $auditor = User::factory()->create(['activo' => true])->assignRole('Auditor');
    $analista = User::factory()->create(['activo' => true])->assignRole('Analista de Riesgos');
    $senior = User::factory()->create(['activo' => true])->assignRole('Analista de Riesgos');
    $senior->givePermissionTo('aprobaciones.monto_alto');
    $supervisor = User::factory()->create(['activo' => true])->assignRole('Supervisor');

    $vehicular = Producto::where('codigo', 'CREDITO_VEHICULAR')->firstOrFail();

    /** @var SolicitudService $solService */
    $solService = app(SolicitudService::class);
    $solicitudAlta = $solService->registrar([
        'producto_id' => $vehicular->id,
        'canal' => Canal::Agencia->value,
        'monto' => 30000,
        'plazo_meses' => 48,
        'documentos_completos' => true,
        'cliente' => [
            'tipo_documento' => 'DNI',
            'documento' => '79220001',
            'nombres' => 'Cliente Monto Alto',
            'ingreso_mensual' => 11000,
            'score_crediticio' => 720,
        ],
    ], $asesor);
    $solicitudAlta = $solService->procesarConMotor($solicitudAlta, $asesor);

    // Admin, Asesor y Auditor no acceden a bandeja ni deciden
    $this->actingAs($admin)->get('/aprobaciones')->assertForbidden();
    $this->actingAs($asesor)->get('/aprobaciones')->assertForbidden();
    $this->actingAs($auditor)->get('/aprobaciones')->assertForbidden();
    $this->actingAs($admin)
        ->post("/aprobaciones/{$solicitudAlta->id}/decidir", [
            'decision' => 'aprobar',
            'comentario' => 'Intento de admin que debe ser bloqueado',
        ])
        ->assertForbidden();

    // Analista normal no puede decidir una solicitud que requiere senior
    $this->actingAs($analista)
        ->post("/aprobaciones/{$solicitudAlta->id}/decidir", [
            'decision' => 'aprobar',
            'comentario' => 'Analista normal sin permiso de monto alto',
        ])
        ->assertForbidden();

    // Senior accede a la pantalla de decisión
    $this->actingAs($senior)->get("/aprobaciones/{$solicitudAlta->id}")->assertOk();

    // Comentario obligatorio (corto -> error)
    $this->actingAs($senior)
        ->post("/aprobaciones/{$solicitudAlta->id}/decidir", [
            'decision' => 'aprobar',
            'comentario' => 'ok',
        ])
        ->assertSessionHasErrors('comentario');

    // Motivo obligatorio al rechazar
    $this->actingAs($senior)
        ->post("/aprobaciones/{$solicitudAlta->id}/decidir", [
            'decision' => 'rechazar',
            'comentario' => 'Capacidad de pago insuficiente según análisis.',
            'motivo_rechazo' => '',
        ])
        ->assertSessionHasErrors('motivo_rechazo');

    // Senior observa -> Asesor subsana -> Supervisor aprueba
    $this->actingAs($senior)
        ->post("/aprobaciones/{$solicitudAlta->id}/decidir", [
            'decision' => 'observar',
            'comentario' => 'Se requiere constancia laboral actualizada.',
        ])
        ->assertRedirect('/aprobaciones');

    expect($solicitudAlta->fresh()->estado)->toBe(EstadoSolicitud::Observada);

    $this->actingAs($asesor)
        ->post("/solicitudes/{$solicitudAlta->id}/subsanar", [
            'comentario' => 'Se adjuntó constancia laboral firmada por RRHH.',
            'marcar_documentos_completos' => true,
        ])
        ->assertRedirect();

    expect($solicitudAlta->fresh()->estado)->toBe(EstadoSolicitud::Subsanada);

    $this->actingAs($supervisor)
        ->post("/aprobaciones/{$solicitudAlta->id}/decidir", [
            'decision' => 'aprobar',
            'comentario' => 'Expediente conforme y capacidad de pago verificada.',
        ])
        ->assertRedirect('/aprobaciones');

    expect($solicitudAlta->fresh()->estado)->toBe(EstadoSolicitud::Aprobada);
    expect(Aprobacion::where('solicitud_id', $solicitudAlta->id)->count())->toBe(2);
});

it('mantiene atomicidad si la transición de estado falla al decidir', function () {
    $asesor = User::factory()->create(['activo' => true])->assignRole('Asesor de Agencia');
    $supervisor = User::factory()->create(['activo' => true])->assignRole('Supervisor');
    $producto = Producto::where('codigo', 'PRESTAMO_PERSONAL')->firstOrFail();

    /** @var SolicitudService $solService */
    $solService = app(SolicitudService::class);
    $solicitud = $solService->registrar([
        'producto_id' => $producto->id,
        'canal' => Canal::Agencia->value,
        'monto' => 3000,
        'plazo_meses' => 12,
        'documentos_completos' => true,
        'cliente' => [
            'tipo_documento' => 'DNI',
            'documento' => '79220002',
            'nombres' => 'Cliente Ya Aprobado',
            'ingreso_mensual' => 5000,
            'score_crediticio' => 760,
        ],
    ], $asesor);
    $solicitud = $solService->procesarConMotor($solicitud, $asesor); // Ya quedó Aprobada

    $conteoAntes = Aprobacion::where('solicitud_id', $solicitud->id)->count();

    /** @var AprobacionService $aprobService */
    $aprobService = app(AprobacionService::class);
    expect(fn () => $aprobService->decidir(
        $solicitud,
        $supervisor,
        DecisionAprobacion::Rechazar,
        'No debe permitir rechazar una solicitud ya aprobada.',
        'Política de riesgo del producto',
    ))->toThrow(TransicionInvalidaException::class);

    // No se creó ningún registro adicional en aprobaciones
    expect(Aprobacion::where('solicitud_id', $solicitud->id)->count())->toBe($conteoAntes);
});
