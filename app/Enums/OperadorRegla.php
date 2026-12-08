<?php

namespace App\Enums;

enum OperadorRegla: string
{
    case Igual = '=';
    case Distinto = '!=';
    case Mayor = '>';
    case MayorIgual = '>=';
    case Menor = '<';
    case MenorIgual = '<=';
    case En = 'in';

    public function label(): string
    {
        return match ($this) {
            self::Igual => 'Igual a (=)',
            self::Distinto => 'Distinto de (!=)',
            self::Mayor => 'Mayor que (>)',
            self::MayorIgual => 'Mayor o igual que (>=)',
            self::Menor => 'Menor que (<)',
            self::MenorIgual => 'Menor o igual que (<=)',
            self::En => 'En lista (in)',
        };
    }
}
