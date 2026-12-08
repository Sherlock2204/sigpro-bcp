<?php

namespace App\Services;

use App\Enums\CampoRegla;
use App\Enums\OperadorRegla;
use App\Enums\ResultadoMotor;
use App\Models\EvaluacionMotor;
use App\Models\ReglaEvaluacion;
use App\Models\Solicitud;
use Illuminate\Support\Collection;

class MotorReglasService
{
    public function __construct(
        private readonly ConsultaRiesgoService $riesgoService,
    ) {}

    /**
     * Construye el contexto tipado que consumen las reglas del motor.
     *
     * @return array<string, mixed>
     */
    public function construirContexto(Solicitud $solicitud): array
    {
        $solicitud->loadMissing(['cliente', 'producto']);

        $monto = (float) $solicitud->monto;
        $plazoMeses = (int) $solicitud->plazo_meses;
        $score = $solicitud->score_consultado ?? $this->riesgoService->consultarScore($solicitud->cliente);
        $cuota = $solicitud->cuota_estimada !== null
            ? (float) $solicitud->cuota_estimada
            : $this->riesgoService->calcularCuotaMensual(
                $monto,
                (float) ($solicitud->producto?->tasa_referencial_anual ?? 18),
                $plazoMeses,
            );

        $ingreso = $solicitud->cliente?->ingresoMensualNumerico() ?? 0.0;
        $ratio = $ingreso > 0 ? round($cuota / $ingreso, 4) : 1.0;

        return [
            'monto' => $monto,
            'score_crediticio' => (int) $score,
            'documentos_completos' => (bool) $solicitud->documentos_completos,
            'ratio_cuota_ingreso' => $ratio,
            'plazo_meses' => $plazoMeses,
            'canal' => $solicitud->canal->value,
            'producto' => $solicitud->producto?->codigo ?? '',
        ];
    }

    /**
     * Evalúa el contexto contra las reglas activas sin persistir en BD (ideal para simulador).
     *
     * @param  array<string, mixed>  $contexto
     * @return array{
     *   resultado: ResultadoMotor,
     *   regla_ganadora: array<string, mixed>|null,
     *   evaluacion_grupos: list<array<string, mixed>>,
     *   contexto: array<string, mixed>
     * }
     */
    public function simularContexto(array $contexto): array
    {
        $contextoNormalizado = [
            'monto' => (float) ($contexto['monto'] ?? 0),
            'score_crediticio' => (int) ($contexto['score_crediticio'] ?? 0),
            'documentos_completos' => filter_var($contexto['documentos_completos'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'ratio_cuota_ingreso' => (float) ($contexto['ratio_cuota_ingreso'] ?? 0),
            'plazo_meses' => (int) ($contexto['plazo_meses'] ?? 12),
            'canal' => (string) ($contexto['canal'] ?? 'agencia'),
            'producto' => strtoupper((string) ($contexto['producto'] ?? '')),
        ];

        $reglasActivas = ReglaEvaluacion::query()
            ->activas()
            ->orderBy('prioridad')
            ->orderBy('grupo')
            ->orderBy('id')
            ->get();

        /** @var Collection<string, Collection<int, ReglaEvaluacion>> $grupos */
        $grupos = $reglasActivas->groupBy('grupo')
            ->sortBy(fn (Collection $items): int => (int) $items->min('prioridad'));

        $evaluacionGrupos = [];
        $ganadora = null;
        $resultadoFinal = ResultadoMotor::EvaluacionManual;

        foreach ($grupos as $codigoGrupo => $condiciones) {
            /** @var ReglaEvaluacion $primera */
            $primera = $condiciones->first();
            $detalleCondiciones = [];
            $todasCumplen = true;

            foreach ($condiciones as $condicion) {
                $valorActual = $contextoNormalizado[$condicion->campo->value] ?? null;
                $cumple = $this->evaluarCondicion($condicion->campo, $condicion->operador, $condicion->valor, $valorActual);

                if (! $cumple) {
                    $todasCumplen = false;
                }

                $detalleCondiciones[] = [
                    'campo' => $condicion->campo->value,
                    'campo_label' => $condicion->campo->label(),
                    'operador' => $condicion->operador->value,
                    'valor_regla' => $condicion->valor,
                    'valor_actual' => $valorActual,
                    'cumple' => $cumple,
                ];
            }

            $registroGrupo = [
                'grupo' => (string) $codigoGrupo,
                'nombre' => $primera->nombre,
                'prioridad' => $primera->prioridad,
                'resultado' => $primera->resultado->value,
                'resultado_label' => $primera->resultado->label(),
                'cumplida' => $todasCumplen,
                'condiciones' => $detalleCondiciones,
            ];

            $evaluacionGrupos[] = $registroGrupo;

            if ($todasCumplen && $ganadora === null) {
                $ganadora = $registroGrupo;
                $resultadoFinal = $primera->resultado;
            }
        }

        return [
            'resultado' => $resultadoFinal,
            'regla_ganadora' => $ganadora,
            'evaluacion_grupos' => $evaluacionGrupos,
            'contexto' => $contextoNormalizado,
        ];
    }

    /**
     * Evalúa una solicitud y persiste el dictamen en evaluaciones_motor para auditoría.
     */
    public function evaluar(Solicitud $solicitud): EvaluacionMotor
    {
        $contexto = $this->construirContexto($solicitud);
        $simulacion = $this->simularContexto($contexto);

        return EvaluacionMotor::create([
            'solicitud_id' => $solicitud->id,
            'resultado' => $simulacion['resultado'],
            'reglas_disparadas' => [
                'ganadora' => $simulacion['regla_ganadora'],
                'grupos' => $simulacion['evaluacion_grupos'],
            ],
            'contexto' => $simulacion['contexto'],
            'created_at' => now(),
        ]);
    }

    private function evaluarCondicion(
        CampoRegla $campo,
        OperadorRegla $operador,
        string $valorRegla,
        mixed $valorActual,
    ): bool {
        if ($operador === OperadorRegla::En) {
            $lista = array_map(
                fn (string $v): string => mb_strtolower(trim($v)),
                explode(',', $valorRegla),
            );

            return in_array(mb_strtolower((string) $valorActual), $lista, true);
        }

        $tipo = $campo->tipo();

        if ($tipo === 'bool') {
            $esperado = filter_var($valorRegla, FILTER_VALIDATE_BOOLEAN);
            $actual = (bool) $valorActual;

            return match ($operador) {
                OperadorRegla::Igual => $actual === $esperado,
                OperadorRegla::Distinto => $actual !== $esperado,
                default => false,
            };
        }

        if ($tipo === 'int' || $tipo === 'float') {
            $esperado = $tipo === 'int' ? (int) $valorRegla : (float) $valorRegla;
            $actual = $tipo === 'int' ? (int) $valorActual : (float) $valorActual;

            return match ($operador) {
                OperadorRegla::Igual => abs($actual - $esperado) < 0.00001,
                OperadorRegla::Distinto => abs($actual - $esperado) >= 0.00001,
                OperadorRegla::Mayor => $actual > $esperado,
                OperadorRegla::MayorIgual => $actual >= $esperado,
                OperadorRegla::Menor => $actual < $esperado,
                OperadorRegla::MenorIgual => $actual <= $esperado,
                default => false,
            };
        }

        $esperadoStr = mb_strtolower(trim($valorRegla));
        $actualStr = mb_strtolower(trim((string) $valorActual));

        return match ($operador) {
            OperadorRegla::Igual => $actualStr === $esperadoStr,
            OperadorRegla::Distinto => $actualStr !== $esperadoStr,
            default => false,
        };
    }
}
