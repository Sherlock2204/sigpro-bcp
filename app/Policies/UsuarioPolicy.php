<?php

namespace App\Policies;

use App\Models\User;

class UsuarioPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('usuarios.gestionar');
    }

    public function create(User $user): bool
    {
        return $user->can('usuarios.gestionar');
    }

    public function update(User $user, User $modelo): bool
    {
        return $user->can('usuarios.gestionar');
    }

    public function toggleActive(User $user, User $modelo): bool
    {
        return $user->can('usuarios.gestionar') && $user->id !== $modelo->id;
    }
}
