<?php

namespace App\Policies;

use App\Enums\Canal;
use App\Models\Solicitud;
use App\Models\User;

class SolicitudPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canAny([
            'solicitudes.ver_todas',
            'solicitudes.ver_agencia',
            'solicitudes.ver_asignadas',
        ]);
    }

    public function view(User $user, Solicitud $solicitud): bool
    {
        if ($user->can('solicitudes.ver_todas')) {
            return true;
        }

        if ($user->can('solicitudes.ver_agencia')) {
            return $solicitud->agencia_id === $user->agencia_id
                || $solicitud->canal !== Canal::Agencia;
        }

        if ($user->can('solicitudes.ver_asignadas')) {
            return $solicitud->analista_id === $user->id;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->can('solicitudes.crear');
    }

    public function subsanar(User $user, Solicitud $solicitud): bool
    {
        if (! $user->can('solicitudes.subsanar')) {
            return false;
        }

        return $solicitud->agencia_id === $user->agencia_id
            || $solicitud->canal !== Canal::Agencia;
    }

    public function desembolsar(User $user, Solicitud $solicitud): bool
    {
        if (! $user->can('solicitudes.desembolsar')) {
            return false;
        }

        if ($user->can('solicitudes.ver_todas')) {
            return true;
        }

        return $solicitud->agencia_id === $user->agencia_id
            || $solicitud->canal !== Canal::Agencia;
    }

    public function reasignar(User $user, Solicitud $solicitud): bool
    {
        return $user->can('solicitudes.reasignar');
    }

    public function decidir(User $user, Solicitud $solicitud): bool
    {
        if (! $user->can('aprobaciones.decidir')) {
            return false;
        }

        if ($solicitud->registrado_por !== null && $solicitud->registrado_por === $user->id) {
            return false;
        }

        if ($solicitud->requiere_senior && ! $user->can('aprobaciones.monto_alto')) {
            return false;
        }

        return $user->can('solicitudes.ver_todas') || $solicitud->analista_id === $user->id;
    }
}
