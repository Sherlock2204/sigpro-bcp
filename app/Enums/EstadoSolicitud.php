<?php

namespace App\Enums;

enum EstadoSolicitud: string
{
    case Registrada = 'registrada';
    case EnEvaluacion = 'en_evaluacion';
    case Observada = 'observada';
    case Subsanada = 'subsanada';
    case Aprobada = 'aprobada';
    case Rechazada = 'rechazada';
    case Desembolsada = 'desembolsada';

    public function label(): string
    {
        return match ($this) {
            self::Registrada => 'Registrada',
            self::EnEvaluacion => 'En evaluación',
            self::Observada => 'Observada',
            self::Subsanada => 'Subsanada',
            self::Aprobada => 'Aprobada',
            self::Rechazada => 'Rechazada',
            self::Desembolsada => 'Desembolsada',
        };
    }

    /**
     * @return list<self>
     */
    public function transicionesPermitidas(): array
    {
        return match ($this) {
            self::Registrada => [self::EnEvaluacion, self::Observada],
            self::EnEvaluacion => [self::Aprobada, self::Observada, self::Rechazada],
            self::Observada => [self::Subsanada],
            self::Subsanada => [self::Observada, self::Aprobada, self::Rechazada],
            self::Aprobada => [self::Desembolsada],
            self::Rechazada, self::Desembolsada => [],
        };
    }

    public function puedeTransicionarA(self $nuevo): bool
    {
        return in_array($nuevo, $this->transicionesPermitidas(), true);
    }

    public function esTerminal(): bool
    {
        return in_array($this, [self::Rechazada, self::Desembolsada], true);
    }
}
