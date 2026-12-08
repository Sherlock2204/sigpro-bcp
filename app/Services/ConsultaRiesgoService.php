<?php

namespace App\Services;

use App\Models\Cliente;

class ConsultaRiesgoService
{
    /**
     * Simula la consulta a central de riesgos usando el score registrado del cliente.
     */
    public function consultarScore(Cliente $cliente): int
    {
        return (int) $cliente->score_crediticio;
    }

    /**
     * Calcula la cuota mensual estimada mediante el sistema francés.
     */
    public function calcularCuotaMensual(float $monto, float $tasaAnualPorcentaje, int $plazoMeses): float
    {
        if ($plazoMeses <= 0 || $monto <= 0) {
            return 0.0;
        }

        $tea = $tasaAnualPorcentaje / 100;
        if ($tea <= 0) {
            return round($monto / $plazoMeses, 2);
        }

        $tem = pow(1 + $tea, 1 / 12) - 1;
        $factor = ($tem * pow(1 + $tem, $plazoMeses)) / (pow(1 + $tem, $plazoMeses) - 1);

        return round($monto * $factor, 2);
    }
}
