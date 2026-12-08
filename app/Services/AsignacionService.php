<?php

namespace App\Services;

use App\Enums\EstadoSolicitud;
use App\Models\Solicitud;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class AsignacionService
{
    public function asignarAnalista(bool $requiereSenior = false, ?int $excluirUsuarioId = null): ?User
    {
        $estadosActivos = [
            EstadoSolicitud::EnEvaluacion->value,
            EstadoSolicitud::Subsanada->value,
        ];

        $queryBase = fn (): Builder => User::query()
            ->activos()
            ->when($excluirUsuarioId !== null, fn (Builder $q) => $q->where('id', '!=', $excluirUsuarioId))
            ->withCount([
                'solicitudesAsignadas as carga_activa' => fn (Builder $q) => $q->whereIn('estado', $estadosActivos),
            ])
            ->orderBy('carga_activa')
            ->orderBy('id');

        if ($requiereSenior) {
            $senior = $queryBase()
                ->role('Analista de Riesgos')
                ->permission('aprobaciones.monto_alto')
                ->first();

            if ($senior !== null) {
                return $senior;
            }

            return $queryBase()
                ->role('Supervisor')
                ->first();
        }

        $analista = $queryBase()
            ->role('Analista de Riesgos')
            ->first();

        if ($analista !== null) {
            return $analista;
        }

        return $queryBase()
            ->role('Supervisor')
            ->first();
    }

    public function asignarAsesor(Solicitud $solicitud): ?User
    {
        if ($solicitud->registrado_por !== null) {
            $registrador = User::query()->activos()->find($solicitud->registrado_por);
            if ($registrador !== null) {
                return $registrador;
            }
        }

        if ($solicitud->agencia_id !== null) {
            $deAgencia = User::query()
                ->activos()
                ->role('Asesor de Agencia')
                ->where('agencia_id', $solicitud->agencia_id)
                ->orderBy('id')
                ->first();

            if ($deAgencia !== null) {
                return $deAgencia;
            }
        }

        return User::query()
            ->activos()
            ->role('Asesor de Agencia')
            ->orderBy('id')
            ->first();
    }
}
