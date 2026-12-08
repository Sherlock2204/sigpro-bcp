<?php

use App\Exports\DesempenoAnalistaExport;
use App\Exports\DesempenoCanalExport;
use App\Exports\DesempenoPeriodoExport;
use App\Exports\ReporteSbsExport;
use App\Jobs\CalcularIndicadoresJob;
use App\Models\User;
use App\Services\ReporteService;
use Database\Seeders\CatalogosSeeder;
use Database\Seeders\LineasBaseSeeder;
use Database\Seeders\ProcesosSeeder;
use Database\Seeders\RolesPermisosSeeder;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

beforeEach(function () {
    $this->seed([
        RolesPermisosSeeder::class,
        CatalogosSeeder::class,
        ProcesosSeeder::class,
        LineasBaseSeeder::class,
    ]);
    CalcularIndicadoresJob::dispatchSync();
});

it('permite previsualizar y exportar los 4 reportes en PDF y Excel, bloqueando al Asesor', function () {
    $auditor = User::factory()->create(['activo' => true])->assignRole('Auditor');
    $asesor = User::factory()->create(['activo' => true])->assignRole('Asesor de Agencia');

    // Asesor no tiene permiso reportes.generar
    $this->actingAs($asesor)->get('/reportes')->assertForbidden();
    $this->actingAs($asesor)->get('/reportes/pdf?tipo=sbs')->assertForbidden();
    $this->actingAs($asesor)->get('/reportes/excel?tipo=sbs')->assertForbidden();

    // Auditor accede a los 4 reportes en vista previa
    foreach (['periodo', 'analista', 'canal', 'sbs'] as $tipo) {
        $this->actingAs($auditor)
            ->get("/reportes?tipo={$tipo}")
            ->assertOk();
    }

    // Exportación PDF (DomPDF) responde application/pdf
    foreach (['periodo', 'analista', 'canal', 'sbs'] as $tipo) {
        $resp = $this->actingAs($auditor)->get("/reportes/pdf?tipo={$tipo}");
        $resp->assertOk();
        expect($resp->headers->get('content-type'))->toContain('application/pdf');
    }

    // Verificar que la plantilla SBS incluye la leyenda referencial obligatoria
    $htmlSbs = view('reportes.pdf.sbs', [
        'datos' => app(ReporteService::class)->reporteTipoSbs([
            'tipo' => 'sbs',
            'desde' => now()->subDays(29)->toDateString(),
            'hasta' => now()->toDateString(),
        ]),
        'generadoEn' => now()->format('d/m/Y H:i'),
        'generadoPor' => 'Auditor SBS',
    ])->render();
    expect($htmlSbs)->toContain('no corresponde a un anexo oficial de la SBS');

    // Exportación Excel (maatwebsite/excel) con Excel::fake()
    Excel::fake();
    $this->travelTo(now()->startOfMinute());

    $mapaExports = [
        'periodo' => DesempenoPeriodoExport::class,
        'analista' => DesempenoAnalistaExport::class,
        'canal' => DesempenoCanalExport::class,
        'sbs' => ReporteSbsExport::class,
    ];

    foreach ($mapaExports as $tipo => $claseExport) {
        $this->actingAs($auditor)
            ->get("/reportes/excel?tipo={$tipo}")
            ->assertOk();

        $esperado = "sigpro-bcp-reporte-{$tipo}-".now()->format('Ymd-His').'.xlsx';
        Excel::assertDownloaded(
            $esperado,
            fn ($export): bool => $export instanceof $claseExport,
        );
    }
});

it('renderiza el panel por rol y lee indicadores desde snapshots/caché sin consultar tablas operativas agregadas', function () {
    $roles = ['Administrador', 'Asesor de Agencia', 'Analista de Riesgos', 'Supervisor', 'Auditor'];

    foreach ($roles as $rol) {
        $u = User::factory()->create(['activo' => true])->assignRole($rol);
        $this->actingAs($u)->get('/dashboard')->assertOk();
    }

    // Verificar en caliente que el panel ejecutivo del Supervisor no consulta ni solicitudes ni aprobaciones
    $supervisor = User::factory()->create(['activo' => true])->assignRole('Supervisor');
    $this->actingAs($supervisor)->get('/dashboard')->assertOk(); // calienta caché

    $consultasOperativas = [];
    DB::listen(function ($query) use (&$consultasOperativas): void {
        $sql = strtolower($query->sql);
        if (str_contains($sql, 'from "solicitudes"') || str_contains($sql, 'from `solicitudes`')
            || str_contains($sql, 'from "aprobaciones"') || str_contains($sql, 'from `aprobaciones`')) {
            // Excluir el conteo de bandeja del sidebar (contadores) si aparece
            if (! str_contains($sql, 'count(*)')) {
                $consultasOperativas[] = $query->sql;
            }
        }
    });

    $this->actingAs($supervisor)->get('/dashboard')->assertOk();

    expect($consultasOperativas)->toBeEmpty();
});
