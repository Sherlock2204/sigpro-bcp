<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('devuelve mensajes de error de autenticacion, validacion y HTTP en espanol', function (): void {
    // 1. Error de credenciales al iniciar sesión
    $user = User::factory()->create(['activo' => true]);
    $loginResp = $this->post('/login', [
        'email' => $user->email,
        'password' => 'clave-incorrecta',
    ]);

    $loginResp->assertSessionHasErrors([
        'email' => 'Las credenciales ingresadas no coinciden con nuestros registros.',
    ]);

    // 2. Errores de validación con nombres de atributos en español
    $canalResp = $this->post('/canal-digital', []);
    $canalResp->assertSessionHasErrors([
        'nombres' => 'El campo nombres completos es obligatorio.',
        'monto' => 'El campo monto es obligatorio.',
        'plazo_meses' => 'El campo plazo en meses es obligatorio.',
    ]);

    // 3. Traducciones JSON de HTTP, Fortify 2FA y Spatie Permission
    expect(__('Forbidden'))->toBe('Acceso denegado')
        ->and(__('Not Found'))->toBe('Página no encontrada')
        ->and(__('This action is unauthorized.'))->toBe('No tienes permisos para realizar esta acción.')
        ->and(__('The provided two factor authentication code was invalid.'))
        ->toBe('El código de autenticación de dos factores no es válido.')
        ->and(__('User does not have the right permissions.'))
        ->toBe('El usuario no tiene los permisos necesarios para esta acción.');
});
