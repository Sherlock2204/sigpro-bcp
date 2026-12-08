<?php

namespace App\Policies;

use App\Models\ReglaEvaluacion;
use App\Models\User;

class ReglaEvaluacionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('reglas.gestionar');
    }

    public function create(User $user): bool
    {
        return $user->can('reglas.gestionar');
    }

    public function update(User $user, ReglaEvaluacion $regla): bool
    {
        return $user->can('reglas.gestionar');
    }

    public function delete(User $user, ReglaEvaluacion $regla): bool
    {
        return $user->can('reglas.gestionar');
    }
}
