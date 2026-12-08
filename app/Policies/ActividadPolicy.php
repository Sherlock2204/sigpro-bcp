<?php

namespace App\Policies;

use App\Models\Actividad;
use App\Models\User;

class ActividadPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canAny([
            'actividades.gestionar_propias',
            'actividades.gestionar_todas',
            'solicitudes.ver_todas',
        ]);
    }

    public function update(User $user, Actividad $actividad): bool
    {
        if ($user->can('actividades.gestionar_todas')) {
            return true;
        }

        return $user->can('actividades.gestionar_propias')
            && $actividad->responsable_id === $user->id;
    }

    public function reasignar(User $user, Actividad $actividad): bool
    {
        return $user->can('actividades.gestionar_todas');
    }
}
