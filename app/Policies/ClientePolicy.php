<?php

namespace App\Policies;

use App\Models\Cliente;
use App\Models\User;

class ClientePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canAny([
            'solicitudes.crear',
            'solicitudes.ver_agencia',
            'solicitudes.ver_asignadas',
            'solicitudes.ver_todas',
        ]);
    }

    public function view(User $user, Cliente $cliente): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->canAny([
            'solicitudes.crear',
            'solicitudes.reasignar',
            'usuarios.gestionar',
        ]);
    }

    public function update(User $user, Cliente $cliente): bool
    {
        return $this->create($user);
    }
}
