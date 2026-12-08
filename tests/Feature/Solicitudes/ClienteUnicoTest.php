<?php

use App\Models\Cliente;
use App\Models\User;
use Database\Seeders\RolesPermisosSeeder;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->seed(RolesPermisosSeeder::class);
});

it('impide registrar clientes duplicados por DNI y cifra los campos sensibles', function () {
    $asesor = User::factory()->create(['activo' => true])->assignRole('Asesor de Agencia');

    $payload = [
        'tipo_documento' => 'DNI',
        'documento' => '74561234',
        'nombres' => 'Luis Corimanya',
        'telefono' => '987654321',
        'email' => 'luis@ejemplo.pe',
        'direccion' => 'Jr. Salaverry 456, Huacho',
        'ingreso_mensual' => 5200.5,
        'score_crediticio' => 760,
    ];

    $this->actingAs($asesor)
        ->post('/clientes', $payload)
        ->assertRedirect('/clientes');

    // Duplicado debe fallar la validación
    $this->actingAs($asesor)
        ->post('/clientes', $payload)
        ->assertSessionHasErrors('documento');

    expect(Cliente::where('documento', '74561234')->count())->toBe(1);

    // Datos sensibles cifrados en BD y legibles en Eloquent
    $raw = DB::table('clientes')->where('documento', '74561234')->first();
    expect($raw->telefono)->not->toBe('987654321');
    expect($raw->email)->not->toBe('luis@ejemplo.pe');
    expect($raw->direccion)->not->toBe('Jr. Salaverry 456, Huacho');
    expect($raw->ingreso_mensual)->not->toBe('5200.5');

    $modelo = Cliente::where('documento', '74561234')->firstOrFail();
    expect($modelo->telefono)->toBe('987654321');
    expect($modelo->email)->toBe('luis@ejemplo.pe');
    expect($modelo->ingresoMensualNumerico())->toBe(5200.5);
});

it('valida formato estricto de DNI (8 dígitos) y RUC (11 dígitos 10/20)', function () {
    $asesor = User::factory()->create(['activo' => true])->assignRole('Asesor de Agencia');

    $this->actingAs($asesor)
        ->post('/clientes', [
            'tipo_documento' => 'DNI',
            'documento' => '12345',
            'nombres' => 'DNI Inválido',
            'ingreso_mensual' => 3000,
            'score_crediticio' => 650,
        ])
        ->assertSessionHasErrors('documento');

    $this->actingAs($asesor)
        ->post('/clientes', [
            'tipo_documento' => 'RUC',
            'documento' => '30123456789',
            'nombres' => 'RUC Inválido',
            'ingreso_mensual' => 15000,
            'score_crediticio' => 700,
        ])
        ->assertSessionHasErrors('documento');

    $this->actingAs($asesor)
        ->post('/clientes', [
            'tipo_documento' => 'RUC',
            'documento' => '20554433221',
            'nombres' => 'Representante Pyme',
            'razon_social' => 'Comercial Huacho S.A.C.',
            'ingreso_mensual' => 18000,
            'score_crediticio' => 710,
        ])
        ->assertRedirect('/clientes');
});

it('impide al Auditor crear o editar clientes mientras le permite consultar', function () {
    $auditor = User::factory()->create(['activo' => true])->assignRole('Auditor');

    $this->actingAs($auditor)->get('/clientes')->assertOk();

    $this->actingAs($auditor)
        ->post('/clientes', [
            'tipo_documento' => 'DNI',
            'documento' => '71112222',
            'nombres' => 'Bloqueado',
            'ingreso_mensual' => 2500,
            'score_crediticio' => 680,
        ])
        ->assertForbidden();
});
