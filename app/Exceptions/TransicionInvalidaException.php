<?php

namespace App\Exceptions;

use App\Enums\EstadoSolicitud;
use DomainException;

class TransicionInvalidaException extends DomainException
{
    public function __construct(
        public readonly ?EstadoSolicitud $estadoAnterior,
        public readonly EstadoSolicitud $estadoNuevo,
    ) {
        $desde = $estadoAnterior?->label() ?? 'Inicio';
        parent::__construct("Transición de estado no permitida: de {$desde} a {$estadoNuevo->label()}.");
    }
}
