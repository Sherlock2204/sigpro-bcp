<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateUsuarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var User $usuario */
        $usuario = $this->route('usuario');

        return $this->user()?->can('update', $usuario) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var User $usuario */
        $usuario = $this->route('usuario');

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class, 'email')->ignore($usuario->id),
            ],
            'password' => ['nullable', 'string', Password::defaults(), 'confirmed'],
            'rol' => ['required', 'string', Rule::exists('roles', 'name')],
            'agencia_id' => ['nullable', 'integer', Rule::exists('agencias', 'id')],
            'activo' => ['boolean'],
            'es_senior' => ['boolean'],
        ];
    }
}
