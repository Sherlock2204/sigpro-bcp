<?php

namespace App\Enums;

enum TipoDocumento: string
{
    case Dni = 'DNI';
    case Ruc = 'RUC';

    public function label(): string
    {
        return $this->value;
    }
}
