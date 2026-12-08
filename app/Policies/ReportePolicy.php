<?php

namespace App\Policies;

use App\Models\User;

class ReportePolicy
{
    public function generar(User $user): bool
    {
        return $user->can('reportes.generar');
    }
}
