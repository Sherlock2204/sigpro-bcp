<?php

namespace App\Enums;

enum Canal: string
{
    case Agencia = 'agencia';
    case Web = 'web';
    case Movil = 'movil';

    public function label(): string
    {
        return match ($this) {
            self::Agencia => 'Agencia',
            self::Web => 'Web',
            self::Movil => 'App Móvil',
        };
    }
}
