<?php

namespace App\Policies;

use App\Models\LineaBase;
use App\Models\User;

class LineaBasePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canAny(['indicadores.ver', 'lineas_base.gestionar']);
    }

    public function update(User $user, LineaBase $lineaBase): bool
    {
        return $user->can('lineas_base.gestionar');
    }
}
