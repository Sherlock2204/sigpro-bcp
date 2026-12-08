<?php

use App\Enums\EstadoSolicitud;
use App\Enums\TipoDocumento;
use App\Models\Agencia;
use App\Models\Cliente;
use App\Models\Proceso;
use App\Models\Producto;
use App\Models\ReglaEvaluacion;
use App\Models\Solicitud;
use App\Models\User;
use Database\Seeders\CatalogosSeeder;
use Database\Seeders\LineasBaseSeeder;
use Database\Seeders\ProcesosSeeder;
use Database\Seeders\ReglasSeeder;
use Database\Seeders\RolesPermisosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed([
        RolesPermisosSeeder::class,
        CatalogosSeeder::class,
        ProcesosSeeder::class,
        ReglasSeeder::class,
        LineasBaseSeeder::class,
    ]);
});

it('ejecuta sin errores el guion completo de demostracion de 7 minutos', function (): void {
    Storage::fake('local');
    Excel::fake();

    $agenciaHuacho = Agencia::where('codigo', 'AG-HUA-01')->firstOrFail();

    $admin = User::factory()->create(['activo' => true, 'agencia_id' => $agenciaHuacho->id]);
    $admin->assignRole('Administrador');

    $supervisor = User::factory()->create(['activo' => true, 'agencia_id' => $agenciaHuacho->id]);
    $supervisor->assignRole('Supervisor');

    $asesor = User::factory()->create(['activo' => true, 'agencia_id' => $agenciaHuacho->id]);
    $asesor->assignRole('Asesor de Agencia');

    $senior = User::factory()->create(['activo' => true, 'agencia_id' => $agenciaHuacho->id]);
    $senior->assignRole('Analista de Riesgos');
    $senior->givePermissionTo('aprobaciones.monto_alto');

    $auditor = User::factory()->create(['activo' => true]);
    $auditor->assignRole('Auditor');

    // Portada institucional y acceso público
    $this->get('/')->assertOk();
    $this->get('/login')->assertOk();
    $this->get('/canal-digital')->assertOk();

    // 1. Supervisor consulta MP-02 (8 pasos AS-IS/TO-BE) y Panel de Control
    $mp02 = Proceso::where('codigo', 'MP-02')->firstOrFail();
    $this->actingAs($supervisor)->get(route('procesos.show', $mp02))->assertOk();
    $this->actingAs($supervisor)->get(route('dashboard'))->assertOk();

    // 2. Aprobación automática en vivo por Canal Digital (S/ 3,000, score 760, docs completos -> R04)
    $prestamoPersonal = Producto::where('codigo', 'PRESTAMO_PERSONAL')->firstOrFail();
    $this->post(route('canal-digital.store'), [
        'canal' => 'movil',
        'tipo_documento' => 'DNI',
        'documento' => '74125896',
        'nombres' => 'Lucía Mendoza Vargas',
        'ingreso_mensual' => 4500,
        'score_crediticio' => 760,
        'producto_id' => $prestamoPersonal->id,
        'monto' => 3000,
        'plazo_meses' => 12,
        'documentos_completos' => true,
    ])->assertRedirect(route('canal-digital.index'));

    $solAuto = Solicitud::whereHas('cliente', fn ($q) => $q->where('documento', '74125896'))->firstOrFail();
    expect($solAuto->estado)->toBe(EstadoSolicitud::Aprobada)
        ->and($solAuto->aprobacion_automatica)->toBeTrue();

    // 3. Flujo con observación -> subsanación -> Analista Senior -> aprobación -> desembolso
    $vehicular = Producto::where('codigo', 'CREDITO_VEHICULAR')->firstOrFail();
    $clienteVehicular = Cliente::create([
        'tipo_documento' => TipoDocumento::Dni,
        'documento' => '45896321',
        'nombres' => 'Carlos Quispe Salazar',
        'telefono' => '987654321',
        'email' => 'carlos.quispe@correo-demo.pe',
        'direccion' => 'Av. 28 de Julio 420, Huacho',
        'ingreso_mensual' => '8500',
        'score_crediticio' => 720,
    ]);

    $this->actingAs($asesor)->post(route('solicitudes.store'), [
        'cliente_id' => $clienteVehicular->id,
        'producto_id' => $vehicular->id,
        'canal' => 'agencia',
        'agencia_id' => $agenciaHuacho->id,
        'monto' => 28000,
        'plazo_meses' => 36,
        'documentos_completos' => false,
        'enviar_ahora' => true,
    ])->assertRedirect();

    $solVehicular = Solicitud::where('cliente_id', $clienteVehicular->id)->firstOrFail();
    expect($solVehicular->estado)->toBe(EstadoSolicitud::Observada);

    // Asesor adjunta proforma y subsana -> motor deriva a Senior (R02)
    $this->actingAs($asesor)->post(route('solicitudes.subsanar', $solVehicular), [
        'comentario' => 'Se adjunta proforma vehicular del concesionario y boletas de pago.',
        'marcar_documentos_completos' => true,
        'archivos' => [UploadedFile::fake()->create('proforma_vehicular.pdf', 120, 'application/pdf')],
        'archivos_tipos' => ['Proforma vehicular'],
    ])->assertRedirect();

    $solVehicular->refresh();
    expect($solVehicular->estado)->toBe(EstadoSolicitud::Subsanada)
        ->and($solVehicular->requiere_senior)->toBeTrue()
        ->and($solVehicular->analista_id)->toBe($senior->id);

    // Analista Senior aprueba con comentario obligatorio
    $this->actingAs($senior)->post(route('aprobaciones.decidir', $solVehicular), [
        'decision' => 'aprobar',
        'comentario' => 'Capacidad de pago y garantías vehiculares verificadas satisfactoriamente.',
    ])->assertRedirect(route('aprobaciones.index'));

    $solVehicular->refresh();
    expect($solVehicular->estado)->toBe(EstadoSolicitud::Aprobada);

    // Asesor desembolsa
    $this->actingAs($asesor)->post(route('solicitudes.desembolsar', $solVehicular), [
        'comentario' => 'Abono ejecutado a cuenta BCP del cliente.',
    ])->assertRedirect();

    $solVehicular->refresh();
    expect($solVehicular->estado)->toBe(EstadoSolicitud::Desembolsada)
        ->and($solVehicular->historial()->count())->toBeGreaterThanOrEqual(5);

    // 4. Admin prueba contexto con R05 inactiva (manual), activa R05 y verifica aprobación automática por R05
    $contextoR05 = [
        'monto' => 8000,
        'score_crediticio' => 780,
        'documentos_completos' => true,
        'ratio_cuota_ingreso' => 0.25,
        'plazo_meses' => 18,
        'canal' => 'movil',
        'producto' => 'PRESTAMO_PERSONAL',
    ];

    $this->actingAs($admin)->postJson(route('reglas.probar'), $contextoR05)
        ->assertOk()
        ->assertJsonPath('resultado', 'EVALUACION_MANUAL');

    $this->actingAs($admin)->patch(route('reglas.toggle', 'R05'))->assertRedirect();
    expect(ReglaEvaluacion::where('grupo', 'R05')->firstOrFail()->activa)->toBeTrue();

    $this->actingAs($admin)->postJson(route('reglas.probar'), $contextoR05)
        ->assertOk()
        ->assertJsonPath('resultado', 'APROBACION_AUTOMATICA')
        ->assertJsonPath('regla_ganadora.grupo', 'R05');

    // 5. Auditor (solo lectura): bloqueado en escritura, descarga PDF SBS y Excel analista
    $this->actingAs($auditor)->post(route('indicadores.recalcular'))->assertForbidden();
    $this->actingAs($auditor)->get(route('reportes.pdf', ['tipo' => 'sbs']))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');
    $this->actingAs($auditor)->get(route('reportes.excel', ['tipo' => 'analista']))
        ->assertOk();

    // 6. Supervisor recalcula indicadores correctamente
    $this->actingAs($supervisor)->post(route('indicadores.recalcular'))->assertRedirect();
});
