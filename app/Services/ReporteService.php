<?php

namespace App\Services;

use App\Enums\Canal;
use App\Enums\DecisionAprobacion;
use App\Enums\EstadoSolicitud;
use App\Models\Aprobacion;
use App\Models\Solicitud;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class ReporteService
{
    public const LEYENDA_SBS = 'Formato referencial con fines académicos; no corresponde a un anexo oficial de la SBS. Todos los datos son simulados.';

    /**
     * @param  array<string, mixed>  $filtros
     * @return Builder<Solicitud>
     */
    private function consultaBaseSolicitudes(array $filtros): Builder
    {
        $desde = Carbon::parse($filtros['desde'])->startOfDay();
        $hasta = Carbon::parse($filtros['hasta'])->endOfDay();

        return Solicitud::query()
            ->whereBetween('fecha_registro', [$desde, $hasta])
            ->when(! empty($filtros['producto_id']), fn (Builder $q) => $q->where('producto_id', (int) $filtros['producto_id']))
            ->when(! empty($filtros['canal']), fn (Builder $q) => $q->where('canal', (string) $filtros['canal']))
            ->when(! empty($filtros['agencia_id']), fn (Builder $q) => $q->where('agencia_id', (int) $filtros['agencia_id']))
            ->when(! empty($filtros['analista_id']), fn (Builder $q) => $q->where('analista_id', (int) $filtros['analista_id']));
    }

    /**
     * 1. Reporte de desempeño por periodo (día / semana / mes).
     *
     * @param  array<string, mixed>  $filtros
     * @return array<string, mixed>
     */
    public function desempenoPeriodo(array $filtros): array
    {
        $agrupacion = $filtros['agrupacion'] ?? 'semana';
        $diasAbandono = (int) config('sigpro.dias_abandono', 10);
        $corteAbandono = now()->subDays($diasAbandono);

        $solicitudes = $this->consultaBaseSolicitudes($filtros)->orderBy('fecha_registro')->get();

        $agrupadas = $solicitudes->groupBy(function (Solicitud $s) use ($agrupacion): string {
            return match ($agrupacion) {
                'dia' => $s->fecha_registro->format('Y-m-d'),
                'mes' => $s->fecha_registro->format('Y-m'),
                default => $s->fecha_registro->copy()->startOfWeek()->format('Y-m-d'),
            };
        });

        $filas = $agrupadas->map(function (Collection $grupo, string $clave) use ($corteAbandono): array {
            $recibidas = $grupo->count();
            $decididas = $grupo->whereNotNull('fecha_decision');
            $resueltas = $decididas->count();

            $tiempoProm = $resueltas > 0
                ? round($decididas->avg(fn (Solicitud $s): float => max(0.0, $s->fecha_registro->diffInMinutes($s->fecha_decision) / 60.0)), 2)
                : 0.0;

            $pctPlazo = $resueltas > 0
                ? round(($decididas->where('en_plazo', true)->count() / $resueltas) * 100, 1)
                : 0.0;

            $pctAuto = $resueltas > 0
                ? round(($decididas->where('aprobacion_automatica', true)->count() / $resueltas) * 100, 1)
                : 0.0;

            $abandonadas = $grupo->filter(fn (Solicitud $s): bool => $s->estado === EstadoSolicitud::Observada
                && $s->fecha_registro->lessThanOrEqualTo($corteAbandono))->count();
            $tasaAbandono = $recibidas > 0 ? round(($abandonadas / $recibidas) * 100, 1) : 0.0;

            return [
                'periodo' => $clave,
                'recibidas' => $recibidas,
                'resueltas' => $resueltas,
                'tiempo_promedio_h' => $tiempoProm,
                'pct_en_plazo' => $pctPlazo,
                'pct_aprob_auto' => $pctAuto,
                'tasa_abandono' => $tasaAbandono,
            ];
        })->values()->all();

        $decTotal = $solicitudes->whereNotNull('fecha_decision');
        $resTotal = $decTotal->count();

        return [
            'titulo' => 'Reporte de Desempeño por Periodo',
            'agrupacion' => $agrupacion,
            'filtros' => $filtros,
            'resumen' => [
                'recibidas' => $solicitudes->count(),
                'resueltas' => $resTotal,
                'tiempo_promedio_h' => $resTotal > 0
                    ? round($decTotal->avg(fn (Solicitud $s): float => max(0.0, $s->fecha_registro->diffInMinutes($s->fecha_decision) / 60.0)), 2)
                    : 0.0,
                'pct_en_plazo' => $resTotal > 0
                    ? round(($decTotal->where('en_plazo', true)->count() / $resTotal) * 100, 1)
                    : 0.0,
                'pct_aprob_auto' => $resTotal > 0
                    ? round(($decTotal->where('aprobacion_automatica', true)->count() / $resTotal) * 100, 1)
                    : 0.0,
            ],
            'filas' => $filas,
        ];
    }

    /**
     * 2. Reporte de desempeño por analista.
     *
     * @param  array<string, mixed>  $filtros
     * @return array<string, mixed>
     */
    public function desempenoAnalista(array $filtros): array
    {
        $desde = Carbon::parse($filtros['desde'])->startOfDay();
        $hasta = Carbon::parse($filtros['hasta'])->endOfDay();

        $analistas = User::query()
            ->role(['Analista de Riesgos', 'Supervisor'])
            ->when(! empty($filtros['analista_id']), fn (Builder $q) => $q->where('id', (int) $filtros['analista_id']))
            ->orderBy('name')
            ->get(['id', 'name']);

        $aprobaciones = Aprobacion::query()
            ->where('origen', 'manual')
            ->whereBetween('created_at', [$desde, $hasta])
            ->whereHas('solicitud', function (Builder $q) use ($filtros): void {
                $q->when(! empty($filtros['producto_id']), fn (Builder $sq) => $sq->where('producto_id', (int) $filtros['producto_id']))
                    ->when(! empty($filtros['canal']), fn (Builder $sq) => $sq->where('canal', (string) $filtros['canal']))
                    ->when(! empty($filtros['agencia_id']), fn (Builder $sq) => $sq->where('agencia_id', (int) $filtros['agencia_id']));
            })
            ->with('solicitud:id,fecha_registro,fecha_decision,en_plazo')
            ->get()
            ->groupBy('usuario_id');

        $filas = $analistas->map(function (User $u) use ($aprobaciones): array {
            /** @var Collection<int, Aprobacion> $lista */
            $lista = $aprobaciones->get($u->id, collect());
            $total = $lista->count();
            $aprobadas = $lista->where('decision', DecisionAprobacion::Aprobar)->count();
            $observadas = $lista->where('decision', DecisionAprobacion::Observar)->count();
            $rechazadas = $lista->where('decision', DecisionAprobacion::Rechazar)->count();

            $conDecisionFinal = $lista->filter(fn (Aprobacion $a): bool => $a->solicitud?->fecha_decision !== null);
            $cntFinal = $conDecisionFinal->count();

            $tiempoProm = $cntFinal > 0
                ? round($conDecisionFinal->avg(fn (Aprobacion $a): float => max(0.0, $a->solicitud->fecha_registro->diffInMinutes($a->solicitud->fecha_decision) / 60.0)), 2)
                : 0.0;

            $pctPlazo = $cntFinal > 0
                ? round(($conDecisionFinal->filter(fn (Aprobacion $a): bool => (bool) $a->solicitud->en_plazo)->count() / $cntFinal) * 100, 1)
                : 0.0;

            $diasActivos = $lista->map(fn (Aprobacion $a): string => $a->created_at->format('Y-m-d'))->unique()->count();
            $prodDia = $diasActivos > 0 ? round($total / $diasActivos, 2) : 0.0;

            return [
                'analista' => $u->name,
                'decisiones' => $total,
                'aprobadas' => $aprobadas,
                'observadas' => $observadas,
                'rechazadas' => $rechazadas,
                'tiempo_promedio_h' => $tiempoProm,
                'pct_en_plazo' => $pctPlazo,
                'productividad_dia' => $prodDia,
            ];
        })->sortByDesc('decisiones')->values()->all();

        return [
            'titulo' => 'Reporte de Desempeño por Analista',
            'filtros' => $filtros,
            'filas' => $filas,
        ];
    }

    /**
     * 3. Reporte de desempeño por canal (agencia / web / móvil).
     *
     * @param  array<string, mixed>  $filtros
     * @return array<string, mixed>
     */
    public function desempenoCanal(array $filtros): array
    {
        $diasAbandono = (int) config('sigpro.dias_abandono', 10);
        $corteAbandono = now()->subDays($diasAbandono);
        $solicitudes = $this->consultaBaseSolicitudes($filtros)->get();

        $filas = collect(Canal::cases())->map(function (Canal $canal) use ($solicitudes, $corteAbandono): array {
            $grupo = $solicitudes->where('canal', $canal);
            $recibidas = $grupo->count();
            $decididas = $grupo->whereNotNull('fecha_decision');
            $resueltas = $decididas->count();
            $aprobadas = $grupo->whereIn('estado', [EstadoSolicitud::Aprobada, EstadoSolicitud::Desembolsada])->count();

            $tiempoProm = $resueltas > 0
                ? round($decididas->avg(fn (Solicitud $s): float => max(0.0, $s->fecha_registro->diffInMinutes($s->fecha_decision) / 60.0)), 2)
                : 0.0;

            $pctAprob = $resueltas > 0 ? round(($aprobadas / $resueltas) * 100, 1) : 0.0;
            $pctAuto = $resueltas > 0 ? round(($decididas->where('aprobacion_automatica', true)->count() / $resueltas) * 100, 1) : 0.0;
            $pctPlazo = $resueltas > 0 ? round(($decididas->where('en_plazo', true)->count() / $resueltas) * 100, 1) : 0.0;

            $abandonadas = $grupo->filter(fn (Solicitud $s): bool => $s->estado === EstadoSolicitud::Observada
                && $s->fecha_registro->lessThanOrEqualTo($corteAbandono))->count();
            $tasaAbandono = $recibidas > 0 ? round(($abandonadas / $recibidas) * 100, 1) : 0.0;

            return [
                'canal' => $canal->label(),
                'recibidas' => $recibidas,
                'resueltas' => $resueltas,
                'monto_total' => round((float) $grupo->sum('monto'), 2),
                'tiempo_promedio_h' => $tiempoProm,
                'pct_aprobacion' => $pctAprob,
                'pct_aprob_auto' => $pctAuto,
                'pct_en_plazo' => $pctPlazo,
                'tasa_abandono' => $tasaAbandono,
            ];
        })->values()->all();

        return [
            'titulo' => 'Reporte de Desempeño por Canal Omnicanal',
            'filtros' => $filtros,
            'filas' => $filas,
        ];
    }

    /**
     * 4. Reporte regulatorio tipo SBS (referencial académico).
     *
     * @param  array<string, mixed>  $filtros
     * @return array<string, mixed>
     */
    public function reporteTipoSbs(array $filtros): array
    {
        $solicitudes = $this->consultaBaseSolicitudes($filtros)
            ->with(['cliente:id,tipo_documento,documento,nombres', 'producto:id,codigo,nombre', 'historial'])
            ->orderByDesc('fecha_registro')
            ->get();

        $decididas = $solicitudes->whereNotNull('fecha_decision');
        $aprobadasYDes = $solicitudes->whereIn('estado', [EstadoSolicitud::Aprobada, EstadoSolicitud::Desembolsada]);
        $desembolsadas = $solicitudes->where('estado', EstadoSolicitud::Desembolsada);
        $rechazadas = $solicitudes->where('estado', EstadoSolicitud::Rechazada);

        $resumen = [
            'total_solicitudes' => $solicitudes->count(),
            'total_decididas' => $decididas->count(),
            'total_aprobadas' => $aprobadasYDes->count(),
            'total_desembolsadas' => $desembolsadas->count(),
            'total_rechazadas' => $rechazadas->count(),
            'monto_aprobado' => round((float) $aprobadasYDes->sum('monto'), 2),
            'monto_desembolsado' => round((float) $desembolsadas->sum('monto'), 2),
            'pct_en_plazo' => $decididas->count() > 0
                ? round(($decididas->where('en_plazo', true)->count() / $decididas->count()) * 100, 1)
                : 0.0,
            'pct_aprob_auto' => $decididas->count() > 0
                ? round(($decididas->where('aprobacion_automatica', true)->count() / $decididas->count()) * 100, 1)
                : 0.0,
        ];

        // Desglose por Producto y Canal
        $porProductoCanal = $solicitudes
            ->groupBy(fn (Solicitud $s): string => ($s->producto?->nombre ?? 'Otro').'|'.$s->canal->label())
            ->map(function (Collection $g, string $clave): array {
                [$prod, $can] = explode('|', $clave, 2);
                $apr = $g->whereIn('estado', [EstadoSolicitud::Aprobada, EstadoSolicitud::Desembolsada]);
                $des = $g->where('estado', EstadoSolicitud::Desembolsada);

                return [
                    'producto' => $prod,
                    'canal' => $can,
                    'total' => $g->count(),
                    'aprobadas' => $apr->count(),
                    'monto_aprobado' => round((float) $apr->sum('monto'), 2),
                    'desembolsadas' => $des->count(),
                    'monto_desembolsado' => round((float) $des->sum('monto'), 2),
                ];
            })
            ->sortBy('producto')
            ->values()
            ->all();

        // Rechazos por motivo tipificado
        $rechazosPorMotivo = $rechazadas
            ->groupBy(fn (Solicitud $s): string => $s->motivo_rechazo ?: 'Sin motivo especificado')
            ->map(fn (Collection $g, string $motivo): array => [
                'motivo' => $motivo,
                'cantidad' => $g->count(),
                'monto_rechazado' => round((float) $g->sum('monto'), 2),
            ])
            ->sortByDesc('cantidad')
            ->values()
            ->all();

        // Muestra de trazabilidad auditable (últimas 25 decididas)
        $trazabilidad = $decididas->take(25)->map(function (Solicitud $s): array {
            $ultimoHist = $s->historial->last();

            return [
                'codigo' => $s->codigo,
                'documento' => $s->cliente?->documento ?? '—',
                'producto' => $s->producto?->nombre ?? '—',
                'canal' => $s->canal->label(),
                'monto' => round((float) $s->monto, 2),
                'estado' => $s->estado->label(),
                'origen' => $s->aprobacion_automatica ? 'Motor BRMS' : 'Evaluación manual',
                'en_plazo' => $s->en_plazo ? 'Sí' : 'No',
                'fecha_decision' => $s->fecha_decision?->format('d/m/Y H:i') ?? '—',
                'uuid_traza' => $ultimoHist ? substr((string) $ultimoHist->id, 0, 12) : '—',
            ];
        })->values()->all();

        return [
            'titulo' => 'Reporte Regulatorio de Operaciones Crediticias (Tipo SBS)',
            'leyenda' => self::LEYENDA_SBS,
            'filtros' => $filtros,
            'resumen' => $resumen,
            'por_producto_canal' => $porProductoCanal,
            'rechazos_por_motivo' => $rechazosPorMotivo,
            'trazabilidad' => $trazabilidad,
        ];
    }
}
