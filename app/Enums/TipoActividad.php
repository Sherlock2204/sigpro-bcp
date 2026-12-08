<?php

namespace App\Enums;

enum TipoActividad: string
{
    case ValidarDocumentos = 'validar_documentos';
    case ConsultarRiesgo = 'consultar_riesgo';
    case Evaluar = 'evaluar';
    case Subsanar = 'subsanar';
    case Desembolsar = 'desembolsar';

    public function label(): string
    {
        return match ($this) {
            self::ValidarDocumentos => 'Validar documentos',
            self::ConsultarRiesgo => 'Consultar riesgo',
            self::Evaluar => 'Evaluar solicitud',
            self::Subsanar => 'Subsanar observaciones',
            self::Desembolsar => 'Ejecutar desembolso',
        };
    }
}
