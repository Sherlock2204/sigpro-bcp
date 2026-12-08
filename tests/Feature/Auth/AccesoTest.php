<?php

use App\Models\User;
use Laravel\Fortify\Features;

it('impide entrar al panel a un usuario inactivo y cierra su sesión', function () {
    $user = User::factory()->inactivo()->create();

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertRedirect(route('login'));
    $this->assertGuest();
});

it('crea cuentas inactivas y sin rol al autorregistrarse', function () {
    $this->post(route('register.store'), [
        'name' => 'Nuevo Postulante',
        'email' => 'nuevo@sigpro-bcp.test',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])->assertRedirect(route('dashboard', absolute: false));

    $user = User::where('email', 'nuevo@sigpro-bcp.test')->firstOrFail();

    expect($user->activo)->toBeFalse();
    expect($user->roles)->toHaveCount(0);

    // Al intentar entrar al panel, el middleware activo lo expulsa
    $this->get(route('dashboard'))->assertRedirect(route('login'));
    $this->assertGuest();
});

it('mantiene habilitada la autenticación 2FA TOTP opcional en Fortify', function () {
    expect(Features::enabled(Features::twoFactorAuthentication()))->toBeTrue();
});
