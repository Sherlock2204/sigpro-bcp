<?php

use App\Jobs\CalcularIndicadoresJob;
use App\Models\IndicadorSnapshot;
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

it('escribe snapshots de manera idempotente e incrementa la versión de caché al ejecutar el job', function () {
    /** @var IndicadorService $service */
    $service = app(IndicadorService::class);
    $vInicial = $service->versionCache();

    CalcularIndicadoresJob::dispatchSync();
    $conteo1 = IndicadorSnapshot::count();
    $vDespues1 = $service->versionCache();

    expect($conteo1)->toBeGreaterThan(0);
    expect($vDespues1)->toBe($vInicial + 1);

    // Segunda ejecución: upsert idempotente (sin duplicar filas) y nueva versión de caché
    CalcularIndicadoresJob::dispatchSync();
    $conteo2 = IndicadorSnapshot::count();
    $vDespues2 = $service->versionCache();

    expect($conteo2)->toBe($conteo1);
    expect($vDespues2)->toBe($vDespues1 + 1);

    // Supervisor y Auditor pueden ver /indicadores; solo Admin/Supervisor pueden recalcular
    $supervisor = User::factory()->create(['activo' => true])->assignRole('Supervisor');
    $auditor = User::factory()->create(['activo' => true])->assignRole('Auditor');

    $this->actingAs($auditor)->get('/indicadores')->assertOk();
    $this->actingAs($auditor)->post('/indicadores/recalcular')->assertForbidden();
    $this->actingAs($supervisor)->post('/indicadores/recalcular')->assertRedirect();
});
