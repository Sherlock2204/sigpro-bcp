<?php

namespace App\Enums;

enum DecisionAprobacion: string
{
    case Aprobar = 'aprobar';
    case Observar = 'observar';
    case Rechazar = 'rechazar';

    public function label(): string
    {
        return match ($this) {
            self::Aprobar => 'Aprobar',
            self::Observar => 'Observar',
            self::Rechazar => 'Rechazar',
        };
    }
}
