<?php

namespace App\Http\Controllers;

use App\Enums\EstadoSolicitud;
use App\Models\Actividad;
use App\Models\Solicitud;
use App\Services\IndicadorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Inertia\Response;

class PanelController extends Controller
{
    public function __construct(
        private readonly IndicadorService $indicadorService,
    ) {}

    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $rol = $user->getRoleNames()->first() ?? 'Usuario';
        $version = $this->indicadorService->versionCache();

        $verEjecutivo = $user->can('panel.antes_despues');
        $esAnalista = $user->hasRole('Analista de Riesgos');
        $esAsesor = $user->hasRole('Asesor de Agencia');

        // 1. Indicadores leídos EXCLUSIVAMENTE desde indicador_snapshots + Cache versionada
        $resumen = null;
        if ($verEjecutivo || $esAnalista) {
            $soloAnalistaId = ($esAnalista && ! $verEjecutivo) ? $user->id : null;
            $resumen = Cache::remember(
                "panel:{$rol}:u".($soloAnalistaId ?? 'all').":v{$version}",
                900,
                fn (): array => $this->indicadorService->obtenerResumenDesdeSnapshots($soloAnalistaId),
            );
        }

        // 2. Excepción documentada (D8): lista nominal de solicitudes vencidas (límite 10, caché 60s)
        $vencidas = [];
        if ($verEjecutivo) {
            $vencidas = Cache::remember('panel:vencidas:global', 60, fn (): array => Solicitud::query()
                ->with(['cliente:id,documento,nombres', 'producto:id,nombre', 'analista:id,name'])
                ->vencidas()
                ->orderBy('fecha_limite')
                ->limit(10)
                ->get()
                ->map(fn (Solicitud $s): array => [
                    'id' => $s->id,
                    'codigo' => $s->codigo,
                    'cliente' => $s->cliente?->nombres,
                    'producto' => $s->producto?->nombre,
                    'analista' => $s->analista?->name ?? 'Sin asignar',
                    'estado' => $s->estado->value,
                    'estado_label' => $s->estado->label(),
                    'fecha_limite' => $s->fecha_limite?->format('d/m/Y H:i'),
                    'horas_atraso' => (int) max(1, $s->fecha_limite?->diffInHours(now()) ?? 1),
                ])
                ->all());
        }

        // 3. Bloques operativos para roles específicos (Asesor y Analista)
        $operativoAsesor = null;
        if ($esAsesor) {
            $operativoAsesor = Cache::remember("panel:asesor:u{$user->id}", 60, function () use ($user): array {
                $baseQuery = Solicitud::query()->deAgencia($user->agencia_id);

                $conteos = (clone $baseQuery)
                    ->selectRaw('estado, COUNT(*) as total')
                    ->groupBy('estado')
                    ->pluck('total', 'estado');

                $observadas = (clone $baseQuery)
                    ->with(['cliente:id,documento,nombres', 'producto:id,nombre'])
                    ->where('estado', EstadoSolicitud::Observada->value)
                    ->orderBy('fecha_limite')
                    ->limit(8)
                    ->get()
                    ->map(fn (Solicitud $s): array => [
                        'id' => $s->id,
                        'codigo' => $s->codigo,
                        'cliente' => $s->cliente?->nombres,
                        'producto' => $s->producto?->nombre,
                        'monto' => (float) $s->monto,
                        'fecha_limite' => $s->fecha_limite?->format('d/m/Y H:i'),
                        'vencida' => $s->estaVencida(),
                    ])->all();

                $porDesembolsar = (clone $baseQuery)
                    ->with(['cliente:id,documento,nombres', 'producto:id,nombre'])
                    ->where('estado', EstadoSolicitud::Aprobada->value)
                    ->orderBy('fecha_decision')
                    ->limit(8)
                    ->get()
                    ->map(fn (Solicitud $s): array => [
                        'id' => $s->id,
                        'codigo' => $s->codigo,
                        'cliente' => $s->cliente?->nombres,
                        'producto' => $s->producto?->nombre,
                        'monto' => (float) $s->monto,
                        'aprobacion_automatica' => (bool) $s->aprobacion_automatica,
                        'fecha_decision' => $s->fecha_decision?->format('d/m/Y H:i'),
                    ])->all();

                $tareasVencidas = Actividad::query()
                    ->with('solicitud:id,codigo')
                    ->asignadasA($user->id)
                    ->vencidas()
                    ->orderBy('fecha_limite')
                    ->limit(8)
                    ->get()
                    ->map(fn (Actividad $a): array => [
                        'id' => $a->id,
                        'titulo' => $a->titulo,
                        'solicitud_id' => $a->solicitud_id,
                        'solicitud_codigo' => $a->solicitud?->codigo,
                        'fecha_limite' => $a->fecha_limite?->format('d/m/Y H:i'),
                    ])->all();

                return [
                    'conteos' => $conteos,
                    'observadas' => $observadas,
                    'por_desembolsar' => $porDesembolsar,
                    'tareas_vencidas' => $tareasVencidas,
                ];
            });
        }

        $operativoAnalista = null;
        if ($esAnalista) {
            $operativoAnalista = Cache::remember("panel:analista:u{$user->id}", 60, function () use ($user): array {
                $bandeja = Solicitud::query()
                    ->with(['cliente:id,documento,nombres', 'producto:id,nombre'])
                    ->where('analista_id', $user->id)
                    ->whereIn('estado', [EstadoSolicitud::EnEvaluacion->value, EstadoSolicitud::Subsanada->value])
                    ->orderBy('fecha_limite')
                    ->limit(10)
                    ->get()
                    ->map(fn (Solicitud $s): array => [
                        'id' => $s->id,
                        'codigo' => $s->codigo,
                        'cliente' => $s->cliente?->nombres,
                        'producto' => $s->producto?->nombre,
                        'monto' => (float) $s->monto,
                        'estado' => $s->estado->value,
                        'estado_label' => $s->estado->label(),
                        'requiere_senior' => (bool) $s->requiere_senior,
                        'fecha_limite' => $s->fecha_limite?->toIso8601String(),
                        'fecha_limite_texto' => $s->fecha_limite?->format('d/m/Y H:i'),
                        'vencida' => $s->estaVencida(),
                    ])->all();

                $misVencidas = Actividad::query()
                    ->asignadasA($user->id)
                    ->vencidas()
                    ->count();

                return [
                    'bandeja' => $bandeja,
                    'mis_vencidas' => $misVencidas,
                ];
            });
        }

        return Inertia::render('dashboard', [
            'rol' => $rol,
            'verEjecutivo' => $verEjecutivo,
            'esAsesor' => $esAsesor,
            'esAnalista' => $esAnalista,
            'puedeRecalcular' => $user->can('indicadores.recalcular'),
            'resumen' => $resumen,
            'vencidas' => $vencidas,
            'operativoAsesor' => $operativoAsesor,
            'operativoAnalista' => $operativoAnalista,
        ]);
    }
}
