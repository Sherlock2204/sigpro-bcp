<?php

use App\Enums\Canal;
use App\Enums\EstadoSolicitud;
use App\Models\Agencia;
use App\Models\CategoriaProceso;
use App\Models\Cliente;
use App\Models\Proceso;
use App\Models\Producto;
use App\Models\Solicitud;
use App\Models\User;
use Database\Seeders\RolesPermisosSeeder;

beforeEach(function () {
    $this->seed(RolesPermisosSeeder::class);
});

it('controla el acceso a gestión de usuarios según el rol', function (string $rol, int $statusEsperado) {
    $user = User::factory()->create(['activo' => true]);
    $user->assignRole($rol);

    $this->actingAs($user)
        ->get('/usuarios')
        ->assertStatus($statusEsperado);
})->with([
    'Administrador accede' => ['Administrador', 200],
    'Asesor bloqueado' => ['Asesor de Agencia', 403],
    'Analista bloqueado' => ['Analista de Riesgos', 403],
    'Supervisor bloqueado' => ['Supervisor', 403],
    'Auditor bloqueado' => ['Auditor', 403],
]);

it('permite al Administrador crear, editar y activar/desactivar usuarios con rol y permiso senior', function () {
    $admin = User::factory()->create(['activo' => true]);
    $admin->assignRole('Administrador');

    $agencia = Agencia::create([
        'codigo' => 'AG-TEST-01',
        'nombre' => 'Agencia Prueba',
        'ciudad' => 'Huacho',
    ]);

    $this->actingAs($admin)
        ->post('/usuarios', [
            'name' => 'Carlos Senior',
            'email' => 'carlos.senior@sigpro-bcp.test',
            'password' => 'Secret1234!',
            'password_confirmation' => 'Secret1234!',
            'rol' => 'Analista de Riesgos',
            'agencia_id' => $agencia->id,
            'activo' => true,
            'es_senior' => true,
        ])
        ->assertRedirect('/usuarios');

    $creado = User::where('email', 'carlos.senior@sigpro-bcp.test')->firstOrFail();
    expect($creado->hasRole('Analista de Riesgos'))->toBeTrue();
    expect($creado->can('aprobaciones.monto_alto'))->toBeTrue();
    expect($creado->agencia_id)->toBe($agencia->id);

    $this->actingAs($admin)
        ->patch("/usuarios/{$creado->id}/activar")
        ->assertRedirect();

    expect($creado->fresh()->activo)->toBeFalse();

    // El admin no puede desactivarse a sí mismo
    $this->actingAs($admin)
        ->patch("/usuarios/{$admin->id}/activar")
        ->assertForbidden();
});

it('respeta la segregación de funciones en SolicitudPolicy', function () {
    $admin = User::factory()->create(['activo' => true])->assignRole('Administrador');
    $asesor = User::factory()->create(['activo' => true])->assignRole('Asesor de Agencia');
    $analista = User::factory()->create(['activo' => true])->assignRole('Analista de Riesgos');
    $senior = User::factory()->create(['activo' => true])->assignRole('Analista de Riesgos');
    $senior->givePermissionTo('aprobaciones.monto_alto');
    $supervisor = User::factory()->create(['activo' => true])->assignRole('Supervisor');
    $auditor = User::factory()->create(['activo' => true])->assignRole('Auditor');

    $categoria = CategoriaProceso::create(['nombre' => 'Operativos']);
    $proceso = Proceso::create([
        'codigo' => 'MP-02',
        'nombre' => 'Evaluación Crediticia y Desembolso',
        'categoria_id' => $categoria->id,
        'dominio_togaf' => 'Negocio',
        'objetivo' => 'Evaluar solicitudes de crédito',
    ]);
    $producto = Producto::create([
        'codigo' => 'PRESTAMO_PERSONAL',
        'nombre' => 'Préstamo Personal',
        'tasa_referencial_anual' => 18.5,
        'sla_horas' => 48,
        'monto_min' => 1000,
        'monto_max' => 80000,
        'plazo_max_meses' => 60,
        'documentos_requeridos' => ['DNI'],
    ]);
    $cliente = Cliente::create([
        'tipo_documento' => 'DNI',
        'documento' => '71234567',
        'nombres' => 'Juan Pérez',
        'score_crediticio' => 720,
    ]);

    $solicitudNormal = Solicitud::create([
        'codigo' => 'SOL-2026-0001',
        'proceso_id' => $proceso->id,
        'cliente_id' => $cliente->id,
        'producto_id' => $producto->id,
        'canal' => Canal::Agencia,
        'registrado_por' => $asesor->id,
        'analista_id' => $analista->id,
        'monto' => 8000,
        'plazo_meses' => 24,
        'estado' => EstadoSolicitud::EnEvaluacion,
        'requiere_senior' => false,
        'fecha_registro' => now(),
        'fecha_limite' => now()->addHours(48),
    ]);

    $solicitudMontoAlto = Solicitud::create([
        'codigo' => 'SOL-2026-0002',
        'proceso_id' => $proceso->id,
        'cliente_id' => $cliente->id,
        'producto_id' => $producto->id,
        'canal' => Canal::Agencia,
        'registrado_por' => $asesor->id,
        'analista_id' => $senior->id,
        'monto' => 30000,
        'plazo_meses' => 48,
        'estado' => EstadoSolicitud::EnEvaluacion,
        'requiere_senior' => true,
        'fecha_registro' => now(),
        'fecha_limite' => now()->addHours(72),
    ]);

    // Administrador nunca aprueba ni crea solicitudes
    expect($admin->can('decidir', $solicitudNormal))->toBeFalse();
    expect($admin->can('create', Solicitud::class))->toBeFalse();

    // Auditor es estrictamente solo lectura
    expect($auditor->can('view', $solicitudNormal))->toBeTrue();
    expect($auditor->can('create', Solicitud::class))->toBeFalse();
    expect($auditor->can('decidir', $solicitudNormal))->toBeFalse();
    expect($auditor->can('desembolsar', $solicitudNormal))->toBeFalse();

    // Asesor crea pero no decide
    expect($asesor->can('create', Solicitud::class))->toBeTrue();
    expect($asesor->can('decidir', $solicitudNormal))->toBeFalse();

    // Analista decide solo su solicitud normal, no monto alto
    expect($analista->can('decidir', $solicitudNormal))->toBeTrue();
    expect($analista->can('decidir', $solicitudMontoAlto))->toBeFalse();

    // Senior y Supervisor sí pueden decidir monto alto
    expect($senior->can('decidir', $solicitudMontoAlto))->toBeTrue();
    expect($supervisor->can('decidir', $solicitudMontoAlto))->toBeTrue();

    // Nadie decide sobre una solicitud que él mismo registró
    $solicitudPropia = Solicitud::create([
        'codigo' => 'SOL-2026-0003',
        'proceso_id' => $proceso->id,
        'cliente_id' => $cliente->id,
        'producto_id' => $producto->id,
        'canal' => Canal::Agencia,
        'registrado_por' => $supervisor->id,
        'analista_id' => $supervisor->id,
        'monto' => 4000,
        'plazo_meses' => 12,
        'estado' => EstadoSolicitud::EnEvaluacion,
        'requiere_senior' => false,
        'fecha_registro' => now(),
        'fecha_limite' => now()->addHours(48),
    ]);

    expect($supervisor->can('decidir', $solicitudPropia))->toBeFalse();
});
