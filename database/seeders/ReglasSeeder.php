<?php

namespace Database\Seeders;

use App\Enums\CampoRegla;
use App\Enums\OperadorRegla;
use App\Enums\ResultadoMotor;
use App\Models\ReglaEvaluacion;
use Illuminate\Database\Seeder;

class ReglasSeeder extends Seeder
{
    public function run(): void
    {
        $reglas = [
            // R01 — Prioridad 10: documentos incompletos -> OBSERVAR
            [
                'grupo' => 'R01',
                'nombre' => 'Expediente con documentos incompletos',
                'campo' => CampoRegla::DocumentosCompletos,
                'operador' => OperadorRegla::Igual,
                'valor' => 'false',
                'resultado' => ResultadoMotor::Observar,
                'prioridad' => 10,
                'activa' => true,
            ],
            // R02 — Prioridad 20: monto > 20000 -> DERIVAR_SENIOR
            [
                'grupo' => 'R02',
                'nombre' => 'Monto alto requiere analista senior',
                'campo' => CampoRegla::Monto,
                'operador' => OperadorRegla::Mayor,
                'valor' => '20000',
                'resultado' => ResultadoMotor::DerivarSenior,
                'prioridad' => 20,
                'activa' => true,
            ],
            // R03 — Prioridad 30: score < 500 -> EVALUACION_MANUAL (riesgo alto)
            [
                'grupo' => 'R03',
                'nombre' => 'Riesgo alto por score crediticio bajo',
                'campo' => CampoRegla::ScoreCrediticio,
                'operador' => OperadorRegla::Menor,
                'valor' => '500',
                'resultado' => ResultadoMotor::EvaluacionManual,
                'prioridad' => 30,
                'activa' => true,
            ],
            // R04 — Prioridad 40: monto <= 5000 Y score >= 700 Y documentos completos -> APROBACION_AUTOMATICA
            [
                'grupo' => 'R04',
                'nombre' => 'Aprobación automática de bajo riesgo',
                'campo' => CampoRegla::Monto,
                'operador' => OperadorRegla::MenorIgual,
                'valor' => '5000',
                'resultado' => ResultadoMotor::AprobacionAutomatica,
                'prioridad' => 40,
                'activa' => true,
            ],
            [
                'grupo' => 'R04',
                'nombre' => 'Aprobación automática de bajo riesgo',
                'campo' => CampoRegla::ScoreCrediticio,
                'operador' => OperadorRegla::MayorIgual,
                'valor' => '700',
                'resultado' => ResultadoMotor::AprobacionAutomatica,
                'prioridad' => 40,
                'activa' => true,
            ],
            [
                'grupo' => 'R04',
                'nombre' => 'Aprobación automática de bajo riesgo',
                'campo' => CampoRegla::DocumentosCompletos,
                'operador' => OperadorRegla::Igual,
                'valor' => 'true',
                'resultado' => ResultadoMotor::AprobacionAutomatica,
                'prioridad' => 40,
                'activa' => true,
            ],
            // R05 — Prioridad 50 (INACTIVA por defecto para demo en vivo)
            [
                'grupo' => 'R05',
                'nombre' => 'Aprobación automática ampliada (baja carga financiera)',
                'campo' => CampoRegla::RatioCuotaIngreso,
                'operador' => OperadorRegla::MenorIgual,
                'valor' => '0.40',
                'resultado' => ResultadoMotor::AprobacionAutomatica,
                'prioridad' => 50,
                'activa' => false,
            ],
            [
                'grupo' => 'R05',
                'nombre' => 'Aprobación automática ampliada (baja carga financiera)',
                'campo' => CampoRegla::Monto,
                'operador' => OperadorRegla::MenorIgual,
                'valor' => '10000',
                'resultado' => ResultadoMotor::AprobacionAutomatica,
                'prioridad' => 50,
                'activa' => false,
            ],
            [
                'grupo' => 'R05',
                'nombre' => 'Aprobación automática ampliada (baja carga financiera)',
                'campo' => CampoRegla::ScoreCrediticio,
                'operador' => OperadorRegla::MayorIgual,
                'valor' => '750',
                'resultado' => ResultadoMotor::AprobacionAutomatica,
                'prioridad' => 50,
                'activa' => false,
            ],
        ];

        foreach ($reglas as $regla) {
            ReglaEvaluacion::updateOrCreate(
                [
                    'grupo' => $regla['grupo'],
                    'campo' => $regla['campo']->value,
                    'operador' => $regla['operador']->value,
                ],
                $regla,
            );
        }
    }
}
