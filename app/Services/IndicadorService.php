<?php

namespace App\Services;

use App\Enums\Canal;
use App\Enums\EstadoSolicitud;
use App\Models\Aprobacion;
use App\Models\IndicadorSnapshot;
use App\Models\LineaBase;
use App\Models\Producto;
use App\Models\Solicitud;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class IndicadorService
{
    public const CACHE_VERSION_KEY = 'indicadores:version';

    public const INDICADORES_PRINCIPALES = [
        'tiempo_promedio_h',
        'pct_en_plazo',
        'tasa_abandono',
        'pct_aprob_auto',
        'productividad_analista_dia',
    ];

    public function versionCache(): int
    {
        return (int) Cache::get(self::CACHE_VERSION_KEY, 1);
    }

    public function incrementarVersionCache(): int
    {
        $nueva = $this->versionCache() + 1;
        Cache::forever(self::CACHE_VERSION_KEY, $nueva);

        return $nueva;
    }

    /**
     * Calcula los 5 indicadores clave sobre una colección de solicitudes/aprobaciones en [inicio, fin].
     *
     * @param  Collection<int, Solicitud>  $solicitudesPeriodo
     * @param  Collection<int, Solicitud>  $decididasPeriodo
     * @param  Collection<int, Aprobacion>  $aprobacionesManuales
     * @return array<string, array{valor: float, muestra: int}>
     */
    public function calcularMetricasSobreColecciones(
        Collection $solicitudesPeriodo,
        Collection $decididasPeriodo,
        Collection $aprobacionesManuales,
        CarbonInterface $corteAbandono,
    ): array {
        $totalRegistradas = $solicitudesPeriodo->count();
        $totalDecididas = $decididasPeriodo->count();

        // 1. Tiempo promedio de evaluación (horas)
        $tiempoPromedio = 0.0;
        if ($totalDecididas > 0) {
            $sumaHoras = $decididasPeriodo->sum(function (Solicitud $s): float {
                if ($s->fecha_registro === null || $s->fecha_decision === null) {
                    return 0.0;
                }

                return max(0.0, $s->fecha_registro->diffInMinutes($s->fecha_decision) / 60.0);
            });
            $tiempoPromedio = round($sumaHoras / $totalDecididas, 2);
        }

        // 2. % resueltas en plazo
        $enPlazoCount = $decididasPeriodo->where('en_plazo', true)->count();
        $pctEnPlazo = $totalDecididas > 0
            ? round(($enPlazoCount / $totalDecididas) * 100, 2)
            : 0.0;

        // 3. Tasa de abandono (%): Observadas sin subsanar por más de N días
        $abandonadasCount = $solicitudesPeriodo->filter(function (Solicitud $s) use ($corteAbandono): bool {
            if ($s->estado !== EstadoSolicitud::Observada) {
                return false;
            }
            $ref = $s->fecha_inicio_evaluacion ?? $s->fecha_registro;

            return $ref !== null && $ref->lessThanOrEqualTo($corteAbandono);
        })->count();

        $tasaAbandono = $totalRegistradas > 0
            ? round(($abandonadasCount / $totalRegistradas) * 100, 2)
            : 0.0;

        // 4. % aprobación automática
        $autoCount = $decididasPeriodo->where('aprobacion_automatica', true)->count();
        $pctAprobAuto = $totalDecididas > 0
            ? round(($autoCount / $totalDecididas) * 100, 2)
            : 0.0;

        // 5. Productividad por analista y día (decisiones manuales / días activos de analistas)
        $totalManuales = $aprobacionesManuales->count();
        $analistaDias = $aprobacionesManuales
            ->filter(fn (Aprobacion $a): bool => $a->usuario_id !== null && $a->created_at !== null)
            ->map(fn (Aprobacion $a): string => $a->usuario_id.'|'.$a->created_at->format('Y-m-d'))
            ->unique()
            ->count();

        $productividad = $analistaDias > 0
            ? round($totalManuales / $analistaDias, 2)
            : 0.0;

        return [
            'tiempo_promedio_h' => ['valor' => $tiempoPromedio, 'muestra' => $totalDecididas],
            'pct_en_plazo' => ['valor' => $pctEnPlazo, 'muestra' => $totalDecididas],
            'tasa_abandono' => ['valor' => $tasaAbandono, 'muestra' => $totalRegistradas],
            'pct_aprob_auto' => ['valor' => $pctAprobAuto, 'muestra' => $totalDecididas],
            'productividad_analista_dia' => ['valor' => $productividad, 'muestra' => $totalManuales],
            'solicitudes_recibidas' => ['valor' => (float) $totalRegistradas, 'muestra' => $totalRegistradas],
            'solicitudes_resueltas' => ['valor' => (float) $totalDecididas, 'muestra' => $totalDecididas],
        ];
    }

    /**
     * Calcula todos los snapshots (ultimos_30, actual, dia, semana, mes) y los persiste con upsert.
     */
    public function recalcularSnapshots(): int
    {
        $ahora = now();
        $diasAbandono = (int) config('sigpro.dias_abandono', 10);
        $desde95 = $ahora->copy()->subDays(95)->startOfDay();

        $solicitudes = Solicitud::query()
            ->where(function ($q) use ($desde95): void {
                $q->where('fecha_registro', '>=', $desde95)
                    ->orWhere('fecha_decision', '>=', $desde95);
            })
            ->get();

        $aprobacionesManuales = Aprobacion::query()
            ->where('origen', 'manual')
            ->where('created_at', '>=', $desde95)
            ->get();

        $filas = [];
        $push = function (
            string $indicador,
            string $periodoTipo,
            CarbonInterface $inicio,
            CarbonInterface $fin,
            string $dimension,
            string $dimensionValor,
            float $valor,
            int $muestra,
        ) use (&$filas, $ahora): void {
            $filas[] = [
                'indicador' => $indicador,
                'periodo_tipo' => $periodoTipo,
                'periodo_inicio' => $inicio->toDateString(),
                'periodo_fin' => $fin->toDateString(),
                'dimension' => $dimension,
                'dimension_valor' => $dimensionValor,
                'valor' => round($valor, 4),
                'muestra' => $muestra,
                'calculado_en' => $ahora,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ];
        };

        // 1. Foto actual (conteos por estado, activas y vencidas)
        $hoy = $ahora->copy()->startOfDay();
        $conteosEstado = Solicitud::query()
            ->selectRaw('estado, COUNT(*) as total')
            ->groupBy('estado')
            ->pluck('total', 'estado');

        foreach (EstadoSolicitud::cases() as $estado) {
            $cnt = (int) ($conteosEstado[$estado->value] ?? 0);
            $push('conteo_estado', 'actual', $hoy, $hoy, 'estado', $estado->value, (float) $cnt, $cnt);
        }

        $activas = Solicitud::query()
            ->whereNotIn('estado', [EstadoSolicitud::Rechazada->value, EstadoSolicitud::Desembolsada->value])
            ->count();
        $vencidas = Solicitud::vencidas()->count();

        $push('solicitudes_activas', 'actual', $hoy, $hoy, 'global', '', (float) $activas, $activas);
        $push('solicitudes_vencidas_hoy', 'actual', $hoy, $hoy, 'global', '', (float) $vencidas, $vencidas);

        // 2. Ventana principal: últimos 30 días (global + analista + canal + producto)
        $inicio30 = $ahora->copy()->subDays(29)->startOfDay();
        $fin30 = $ahora->copy()->endOfDay();
        $corteAbandono = $ahora->copy()->subDays($diasAbandono);

        $reg30 = $solicitudes->filter(fn (Solicitud $s): bool => $s->fecha_registro !== null && $s->fecha_registro->between($inicio30, $fin30));
        $dec30 = $solicitudes->filter(fn (Solicitud $s): bool => $s->fecha_decision !== null && $s->fecha_decision->between($inicio30, $fin30));
        $man30 = $aprobacionesManuales->filter(fn (Aprobacion $a): bool => $a->created_at !== null && $a->created_at->between($inicio30, $fin30));

        // Limpiar dimensiones antiguas de ultimos_30 antes de insertar la ventana actual
        IndicadorSnapshot::where('periodo_tipo', 'ultimos_30')->delete();
        IndicadorSnapshot::where('periodo_tipo', 'actual')->delete();

        $globales30 = $this->calcularMetricasSobreColecciones($reg30, $dec30, $man30, $corteAbandono);
        foreach ($globales30 as $codigo => $m) {
            $push($codigo, 'ultimos_30', $inicio30, $fin30, 'global', '', $m['valor'], $m['muestra']);
        }

        // Por canal
        foreach (Canal::cases() as $canal) {
            $regC = $reg30->where('canal', $canal);
            $decC = $dec30->where('canal', $canal);
            $mC = $this->calcularMetricasSobreColecciones($regC, $decC, collect(), $corteAbandono);
            foreach (['tiempo_promedio_h', 'pct_en_plazo', 'tasa_abandono', 'pct_aprob_auto', 'solicitudes_recibidas', 'solicitudes_resueltas'] as $cod) {
                $push($cod, 'ultimos_30', $inicio30, $fin30, 'canal', $canal->value, $mC[$cod]['valor'], $mC[$cod]['muestra']);
            }
        }

        // Por producto
        $productos = Producto::all(['id', 'codigo']);
        foreach ($productos as $producto) {
            $regP = $reg30->where('producto_id', $producto->id);
            $decP = $dec30->where('producto_id', $producto->id);
            $mP = $this->calcularMetricasSobreColecciones($regP, $decP, collect(), $corteAbandono);
            foreach (['tiempo_promedio_h', 'pct_en_plazo', 'pct_aprob_auto', 'solicitudes_recibidas', 'solicitudes_resueltas'] as $cod) {
                $push($cod, 'ultimos_30', $inicio30, $fin30, 'producto', $producto->codigo, $mP[$cod]['valor'], $mP[$cod]['muestra']);
            }
        }

        // Por analista (todos los que tienen rol Analista o Supervisor)
        $analistas = User::query()->role(['Analista de Riesgos', 'Supervisor'])->get(['id']);
        foreach ($analistas as $analista) {
            $decA = $dec30->where('analista_id', $analista->id)->where('aprobacion_automatica', false);
            $manA = $man30->where('usuario_id', $analista->id);
            $mA = $this->calcularMetricasSobreColecciones($decA, $decA, $manA, $corteAbandono);
            foreach (['tiempo_promedio_h', 'pct_en_plazo', 'productividad_analista_dia', 'solicitudes_resueltas'] as $cod) {
                $push($cod, 'ultimos_30', $inicio30, $fin30, 'analista', (string) $analista->id, $mA[$cod]['valor'], $mA[$cod]['muestra']);
            }
        }

        // 3. Tendencia semanal: últimas 13 semanas
        for ($i = 12; $i >= 0; $i--) {
            $iniSem = $ahora->copy()->subWeeks($i)->startOfWeek();
            $finSem = $iniSem->copy()->endOfWeek();
            $corteSem = ($finSem->isFuture() ? $ahora->copy() : $finSem->copy())->subDays($diasAbandono);

            $regS = $solicitudes->filter(fn (Solicitud $s): bool => $s->fecha_registro !== null && $s->fecha_registro->between($iniSem, $finSem));
            $decS = $solicitudes->filter(fn (Solicitud $s): bool => $s->fecha_decision !== null && $s->fecha_decision->between($iniSem, $finSem));
            $manS = $aprobacionesManuales->filter(fn (Aprobacion $a): bool => $a->created_at !== null && $a->created_at->between($iniSem, $finSem));
            $mS = $this->calcularMetricasSobreColecciones($regS, $decS, $manS, $corteSem);

            foreach (['tiempo_promedio_h', 'pct_en_plazo', 'pct_aprob_auto', 'solicitudes_recibidas', 'solicitudes_resueltas'] as $cod) {
                $push($cod, 'semana', $iniSem, $finSem, 'global', '', $mS[$cod]['valor'], $mS[$cod]['muestra']);
            }
        }

        // 4. Agregados mensuales: últimos 4 meses
        for ($i = 3; $i >= 0; $i--) {
            $iniMes = $ahora->copy()->subMonths($i)->startOfMonth();
            $finMes = $iniMes->copy()->endOfMonth();
            $corteMes = ($finMes->isFuture() ? $ahora->copy() : $finMes->copy())->subDays($diasAbandono);

            $regM = $solicitudes->filter(fn (Solicitud $s): bool => $s->fecha_registro !== null && $s->fecha_registro->between($iniMes, $finMes));
            $decM = $solicitudes->filter(fn (Solicitud $s): bool => $s->fecha_decision !== null && $s->fecha_decision->between($iniMes, $finMes));
            $manM = $aprobacionesManuales->filter(fn (Aprobacion $a): bool => $a->created_at !== null && $a->created_at->between($iniMes, $finMes));
            $mM = $this->calcularMetricasSobreColecciones($regM, $decM, $manM, $corteMes);

            foreach ($mM as $cod => $val) {
                $push($cod, 'mes', $iniMes, $finMes, 'global', '', $val['valor'], $val['muestra']);
            }
        }

        // 5. Serie diaria: últimos 90 días (recibidas y resueltas)
        $regPorDia = $solicitudes
            ->filter(fn (Solicitud $s): bool => $s->fecha_registro !== null)
            ->groupBy(fn (Solicitud $s): string => $s->fecha_registro->toDateString());
        $decPorDia = $solicitudes
            ->filter(fn (Solicitud $s): bool => $s->fecha_decision !== null)
            ->groupBy(fn (Solicitud $s): string => $s->fecha_decision->toDateString());

        for ($i = 89; $i >= 0; $i--) {
            $dia = $ahora->copy()->subDays($i)->startOfDay();
            $key = $dia->toDateString();
            $rDia = ($regPorDia[$key] ?? collect())->count();
            $dDia = ($decPorDia[$key] ?? collect())->count();
            $push('solicitudes_recibidas', 'dia', $dia, $dia, 'global', '', (float) $rDia, $rDia);
            $push('solicitudes_resueltas', 'dia', $dia, $dia, 'global', '', (float) $dDia, $dDia);
        }

        // Upsert por bloques para compatibilidad con límite de placeholders de SQLite
        foreach (array_chunk($filas, 150) as $lote) {
            IndicadorSnapshot::upsert(
                $lote,
                ['indicador', 'periodo_tipo', 'periodo_inicio', 'dimension', 'dimension_valor'],
                ['periodo_fin', 'valor', 'muestra', 'calculado_en', 'updated_at'],
            );
        }

        return count($filas);
    }

    /**
     * Calcula la mejora entre una línea base y el valor actual.
     *
     * @return array{mejora_texto: string, mejora_numerica: float, favorable: bool, unidad_mejora: string}
     */
    public function calcularMejora(float $base, float $actual, string $sentido, string $unidad): array
    {
        if ($unidad === '%' || abs($base) < 0.0001) {
            $diferencia = round($actual - $base, 1);
            $favorable = $sentido === 'menor_es_mejor' ? $actual <= $base : $actual >= $base;
            $signo = $diferencia > 0 ? '+' : '';

            return [
                'mejora_texto' => "{$signo}{$diferencia} pp",
                'mejora_numerica' => $sentido === 'menor_es_mejor' ? round($base - $actual, 1) : $diferencia,
                'favorable' => $favorable,
                'unidad_mejora' => 'pp',
            ];
        }

        $pct = $sentido === 'menor_es_mejor'
            ? (($base - $actual) / $base) * 100
            : (($actual - $base) / $base) * 100;

        $pctRedondeado = round($pct, 1);
        $favorable = $pctRedondeado >= 0;

        $variacionVisible = $sentido === 'menor_es_mejor'
            ? round((($actual - $base) / $base) * 100, 1)
            : $pctRedondeado;

        $signo = $variacionVisible > 0 ? '+' : '';

        return [
            'mejora_texto' => "{$signo}{$variacionVisible} %",
            'mejora_numerica' => $pctRedondeado,
            'favorable' => $favorable,
            'unidad_mejora' => '%',
        ];
    }

    /**
     * Obtiene los datos consolidados desde indicador_snapshots + lineas_base usando Cache versionada.
     *
     * @return array<string, mixed>
     */
    public function obtenerResumenDesdeSnapshots(?int $soloAnalistaId = null): array
    {
        $version = $this->versionCache();
        $cacheKey = "indicadores:resumen:v{$version}:".($soloAnalistaId ?? 'all');

        return Cache::remember($cacheKey, 900, function () use ($soloAnalistaId): array {
            $lineasBase = LineaBase::query()->get()->keyBy('indicador');

            $snapshots30 = IndicadorSnapshot::query()
                ->where('periodo_tipo', 'ultimos_30')
                ->get();

            $globales30 = $snapshots30
                ->where('dimension', 'global')
                ->keyBy('indicador');

            $ultimaFecha = $snapshots30->max('calculado_en');

            $comparativa = [];
            foreach (self::INDICADORES_PRINCIPALES as $codigo) {
                $lb = $lineasBase->get($codigo);
                $snap = $globales30->get($codigo);
                $actual = $snap ? (float) $snap->valor : 0.0;
                $base = $lb ? (float) $lb->valor : 0.0;
                $unidad = $lb?->unidad ?? '';
                $sentido = $lb?->sentido ?? 'mayor_es_mejor';

                $mejora = $this->calcularMejora($base, $actual, $sentido, $unidad);

                $comparativa[] = [
                    'id' => $lb?->id,
                    'indicador' => $codigo,
                    'nombre' => $lb?->nombre ?? $codigo,
                    'unidad' => $unidad,
                    'sentido' => $sentido,
                    'valor_base' => round($base, 2),
                    'valor_actual' => round($actual, 2),
                    'muestra' => $snap?->muestra ?? 0,
                    'es_supuesto' => $lb ? (bool) $lb->es_supuesto : true,
                    'fuente' => $lb?->fuente ?? 'Supuesto académico',
                    'mejora_texto' => $mejora['mejora_texto'],
                    'mejora_numerica' => $mejora['mejora_numerica'],
                    'favorable' => $mejora['favorable'],
                ];
            }

            // Tendencia semanal (últimas 13 semanas)
            $semanasRaw = IndicadorSnapshot::query()
                ->where('periodo_tipo', 'semana')
                ->where('dimension', 'global')
                ->orderBy('periodo_inicio')
                ->get()
                ->groupBy(fn (IndicadorSnapshot $s): string => $s->periodo_inicio->toDateString());

            $tendenciaSemanal = $semanasRaw->map(function (Collection $items, string $fechaInicio): array {
                $porCod = $items->keyBy('indicador');

                return [
                    'semana' => substr($fechaInicio, 5), // MM-DD
                    'fecha_inicio' => $fechaInicio,
                    'recibidas' => (int) round((float) ($porCod->get('solicitudes_recibidas')?->valor ?? 0)),
                    'resueltas' => (int) round((float) ($porCod->get('solicitudes_resueltas')?->valor ?? 0)),
                    'tiempo_promedio_h' => round((float) ($porCod->get('tiempo_promedio_h')?->valor ?? 0), 2),
                    'pct_en_plazo' => round((float) ($porCod->get('pct_en_plazo')?->valor ?? 0), 1),
                    'pct_aprob_auto' => round((float) ($porCod->get('pct_aprob_auto')?->valor ?? 0), 1),
                ];
            })->values()->all();

            // Por analista
            $usuariosMap = User::query()
                ->role(['Analista de Riesgos', 'Supervisor'])
                ->pluck('name', 'id');

            $analistasRaw = $snapshots30
                ->where('dimension', 'analista')
                ->when($soloAnalistaId !== null, fn (Collection $c) => $c->where('dimension_valor', (string) $soloAnalistaId))
                ->groupBy('dimension_valor');

            $porAnalista = $analistasRaw->map(function (Collection $items, string $uid) use ($usuariosMap): array {
                $porCod = $items->keyBy('indicador');

                return [
                    'analista_id' => (int) $uid,
                    'nombre' => $usuariosMap[(int) $uid] ?? "Usuario #{$uid}",
                    'resueltas' => (int) round((float) ($porCod->get('solicitudes_resueltas')?->valor ?? 0)),
                    'tiempo_promedio_h' => round((float) ($porCod->get('tiempo_promedio_h')?->valor ?? 0), 2),
                    'pct_en_plazo' => round((float) ($porCod->get('pct_en_plazo')?->valor ?? 0), 1),
                    'productividad_dia' => round((float) ($porCod->get('productividad_analista_dia')?->valor ?? 0), 2),
                ];
            })->sortByDesc('resueltas')->values()->all();

            // Por canal
            $porCanal = collect(Canal::cases())->map(function (Canal $canal) use ($snapshots30): array {
                $porCod = $snapshots30
                    ->where('dimension', 'canal')
                    ->where('dimension_valor', $canal->value)
                    ->keyBy('indicador');

                return [
                    'canal' => $canal->value,
                    'nombre' => $canal->label(),
                    'recibidas' => (int) round((float) ($porCod->get('solicitudes_recibidas')?->valor ?? 0)),
                    'resueltas' => (int) round((float) ($porCod->get('solicitudes_resueltas')?->valor ?? 0)),
                    'tiempo_promedio_h' => round((float) ($porCod->get('tiempo_promedio_h')?->valor ?? 0), 2),
                    'pct_en_plazo' => round((float) ($porCod->get('pct_en_plazo')?->valor ?? 0), 1),
                    'pct_aprob_auto' => round((float) ($porCod->get('pct_aprob_auto')?->valor ?? 0), 1),
                    'tasa_abandono' => round((float) ($porCod->get('tasa_abandono')?->valor ?? 0), 1),
                ];
            })->values()->all();

            // Por producto
            $productosMap = Producto::query()->pluck('nombre', 'codigo');
            $porProducto = $snapshots30
                ->where('dimension', 'producto')
                ->groupBy('dimension_valor')
                ->map(function (Collection $items, string $cod) use ($productosMap): array {
                    $porCod = $items->keyBy('indicador');

                    return [
                        'codigo' => $cod,
                        'nombre' => $productosMap[$cod] ?? $cod,
                        'recibidas' => (int) round((float) ($porCod->get('solicitudes_recibidas')?->valor ?? 0)),
                        'resueltas' => (int) round((float) ($porCod->get('solicitudes_resueltas')?->valor ?? 0)),
                        'tiempo_promedio_h' => round((float) ($porCod->get('tiempo_promedio_h')?->valor ?? 0), 2),
                        'pct_en_plazo' => round((float) ($porCod->get('pct_en_plazo')?->valor ?? 0), 1),
                        'pct_aprob_auto' => round((float) ($porCod->get('pct_aprob_auto')?->valor ?? 0), 1),
                    ];
                })->values()->all();

            // Foto actual (conteos por estado)
            $actualSnaps = IndicadorSnapshot::query()
                ->where('periodo_tipo', 'actual')
                ->get();

            $porEstado = collect(EstadoSolicitud::cases())->map(function (EstadoSolicitud $e) use ($actualSnaps): array {
                $s = $actualSnaps->where('dimension', 'estado')->firstWhere('dimension_valor', $e->value);

                return [
                    'estado' => $e->value,
                    'label' => $e->label(),
                    'total' => (int) round((float) ($s?->valor ?? 0)),
                ];
            })->values()->all();

            $activas = (int) round((float) ($actualSnaps->firstWhere('indicador', 'solicitudes_activas')?->valor ?? 0));
            $vencidasHoy = (int) round((float) ($actualSnaps->firstWhere('indicador', 'solicitudes_vencidas_hoy')?->valor ?? 0));

            return [
                'calculado_en' => $ultimaFecha ? Carbon::parse($ultimaFecha)->format('d/m/Y H:i') : null,
                'comparativa' => $comparativa,
                'tendencia_semanal' => $tendenciaSemanal,
                'por_analista' => $porAnalista,
                'por_canal' => $porCanal,
                'por_producto' => $porProducto,
                'por_estado' => $porEstado,
                'activas' => $activas,
                'vencidas_hoy' => $vencidasHoy,
                'recibidas_30d' => (int) round((float) ($globales30->get('solicitudes_recibidas')?->valor ?? 0)),
                'resueltas_30d' => (int) round((float) ($globales30->get('solicitudes_resueltas')?->valor ?? 0)),
            ];
        });
    }
}
