<?php

namespace App\Services;

use App\Enums\DecisionAprobacion;
use App\Enums\EstadoSolicitud;
use App\Models\Aprobacion;
use App\Models\Solicitud;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class AprobacionService
{
    public function __construct(
        private readonly SolicitudService $solicitudService,
    ) {}

    public function decidir(
        Solicitud $solicitud,
        User $decisor,
        DecisionAprobacion $decision,
        string $comentario,
        ?string $motivoRechazo = null,
        ?string $ip = null,
    ): Solicitud {
        Gate::forUser($decisor)->authorize('decidir', $solicitud);

        $nuevoEstado = match ($decision) {
            DecisionAprobacion::Aprobar => EstadoSolicitud::Aprobada,
            DecisionAprobacion::Observar => EstadoSolicitud::Observada,
            DecisionAprobacion::Rechazar => EstadoSolicitud::Rechazada,
        };

        return DB::transaction(function () use ($solicitud, $decisor, $decision, $nuevoEstado, $comentario, $motivoRechazo, $ip): Solicitud {
            $ultimaEvaluacion = $solicitud->evaluacionesMotor()->latest('created_at')->first();

            // Primero validamos y ejecutamos el cambio de estado dentro de la misma transacción
            $actualizada = $this->solicitudService->cambiarEstado(
                $solicitud,
                $nuevoEstado,
                $decisor,
                $comentario,
                [
                    'decision' => $decision->value,
                    'motivo_rechazo' => $decision === DecisionAprobacion::Rechazar ? $motivoRechazo : null,
                ],
                $ip,
            );

            Aprobacion::create([
                'solicitud_id' => $actualizada->id,
                'usuario_id' => $decisor->id,
                'origen' => 'manual',
                'decision' => $decision,
                'comentario' => $comentario,
                'evaluacion_motor_id' => $ultimaEvaluacion?->id,
                'created_at' => now(),
            ]);

            return $actualizada->fresh(['aprobaciones', 'historial', 'actividades']);
        });
    }
}
