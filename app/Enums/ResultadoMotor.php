<?php

namespace App\Enums;

enum ResultadoMotor: string
{
    case AprobacionAutomatica = 'APROBACION_AUTOMATICA';
    case Observar = 'OBSERVAR';
    case DerivarSenior = 'DERIVAR_SENIOR';
    case EvaluacionManual = 'EVALUACION_MANUAL';

    public function label(): string
    {
        return match ($this) {
            self::AprobacionAutomatica => 'Aprobación automática',
            self::Observar => 'Observar',
            self::DerivarSenior => 'Derivar a analista senior',
            self::EvaluacionManual => 'Evaluación manual',
        };
    }
}
