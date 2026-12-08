<?php

use App\Models\CategoriaProceso;
use App\Models\LineaBase;
use App\Models\Proceso;
use App\Models\User;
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

it('siembra los 4 macroprocesos BCP, los 8 pasos del MP-02 y las 5 líneas base', function () {
    expect(Proceso::count())->toBe(4);

    $mp02 = Proceso::where('codigo', 'MP-02')->with('pasos')->firstOrFail();
    expect($mp02->nombre)->toBe('Evaluación Crediticia y Desembolso');
    expect($mp02->pasos)->toHaveCount(8);
    expect($mp02->pasos->first()->situacion_as_is)->not->toBeEmpty();
    expect($mp02->pasos->first()->mejora_to_be)->not->toBeEmpty();

    expect(LineaBase::count())->toBe(5);
    expect(LineaBase::where('es_supuesto', true)->count())->toBe(5);
});

it('permite consultar procesos a todos los roles pero solo el Administrador gestiona procesos y productos', function () {
    $admin = User::factory()->create(['activo' => true])->assignRole('Administrador');
    $asesor = User::factory()->create(['activo' => true])->assignRole('Asesor de Agencia');
    $auditor = User::factory()->create(['activo' => true])->assignRole('Auditor');

    $mp02 = Proceso::where('codigo', 'MP-02')->firstOrFail();
    $categoria = CategoriaProceso::firstOrFail();

    // Todos pueden ver listado y ficha de MP-02
    $this->actingAs($asesor)->get('/procesos')->assertOk();
    $this->actingAs($asesor)->get("/procesos/{$mp02->id}")->assertOk();
    $this->actingAs($auditor)->get("/procesos/{$mp02->id}")->assertOk();

    // Asesor y Auditor no pueden crear procesos ni ver catálogo de gestión de productos
    $this->actingAs($asesor)->post('/procesos', [])->assertForbidden();
    $this->actingAs($auditor)->get('/productos')->assertForbidden();

    // Administrador sí puede crear procesos y gestionar productos
    $this->actingAs($admin)->get('/productos')->assertOk();
    $this->actingAs($admin)->get('/categorias')->assertOk();

    $this->actingAs($admin)
        ->post('/procesos', [
            'codigo' => 'MP-05',
            'nombre' => 'Gestión de Cobranzas',
            'categoria_id' => $categoria->id,
            'dominio_togaf' => 'Negocio',
            'objetivo' => 'Recuperación temprana de cartera',
            'version' => '1.0',
            'estado' => 'vigente',
        ])
        ->assertRedirect();

    expect(Proceso::where('codigo', 'MP-05')->exists())->toBeTrue();
});
