<?php

namespace App\Policies;

use App\Models\Proceso;
use App\Models\User;

class ProcesoPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('procesos.ver');
    }

    public function view(User $user, Proceso $proceso): bool
    {
        return $user->can('procesos.ver');
    }

    public function create(User $user): bool
    {
        return $user->can('procesos.gestionar');
    }

    public function update(User $user, Proceso $proceso): bool
    {
        return $user->can('procesos.gestionar');
    }

    public function delete(User $user, Proceso $proceso): bool
    {
        return $user->can('procesos.gestionar');
    }
}
