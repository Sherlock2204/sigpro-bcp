<?php

namespace App\Enums;

enum CampoRegla: string
{
    case Monto = 'monto';
    case ScoreCrediticio = 'score_crediticio';
    case DocumentosCompletos = 'documentos_completos';
    case RatioCuotaIngreso = 'ratio_cuota_ingreso';
    case PlazoMeses = 'plazo_meses';
    case Canal = 'canal';
    case Producto = 'producto';

    public function label(): string
    {
        return match ($this) {
            self::Monto => 'Monto (S/)',
            self::ScoreCrediticio => 'Score crediticio',
            self::DocumentosCompletos => 'Documentos completos',
            self::RatioCuotaIngreso => 'Ratio cuota / ingreso',
            self::PlazoMeses => 'Plazo (meses)',
            self::Canal => 'Canal de ingreso',
            self::Producto => 'Producto (código)',
        };
    }

    public function tipo(): string
    {
        return match ($this) {
            self::Monto, self::RatioCuotaIngreso => 'float',
            self::ScoreCrediticio, self::PlazoMeses => 'int',
            self::DocumentosCompletos => 'bool',
            self::Canal, self::Producto => 'string',
        };
    }
}
