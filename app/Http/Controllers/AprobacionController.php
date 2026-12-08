<?php

namespace App\Http\Controllers;

use App\Enums\DecisionAprobacion;
use App\Enums\EstadoSolicitud;
use App\Exceptions\TransicionInvalidaException;
use App\Http\Requests\DecidirAprobacionRequest;
use App\Models\Solicitud;
use App\Services\AprobacionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class AprobacionController extends Controller
{
    public function __construct(
        private readonly AprobacionService $aprobacionService,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user?->can('aprobaciones.decidir'), 403);

        $esSupervisor = $user->can('solicitudes.ver_todas');
        $estado = (string) $request->string('estado');
        $soloSenior = $request->boolean('solo_senior');
        $soloVencidas = $request->boolean('solo_vencidas');

        $solicitudes = Solicitud::query()
            ->with([
                'cliente:id,tipo_documento,documento,nombres',
                'producto:id,codigo,nombre',
                'agencia:id,nombre',
                'analista:id,name',
            ])
            ->whereIn('estado', [
                EstadoSolicitud::EnEvaluacion->value,
                EstadoSolicitud::Subsanada->value,
            ])
            ->when(! $esSupervisor, fn ($q) => $q->where('analista_id', $user->id))
            ->when($estado !== '', fn ($q) => $q->where('estado', $estado))
            ->when($soloSenior, fn ($q) => $q->where('requiere_senior', true))
            ->when($soloVencidas, fn ($q) => $q->vencidas())
            ->orderBy('fecha_limite')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Solicitud $s): array => [
                'id' => $s->id,
                'codigo' => $s->codigo,
                'cliente' => $s->cliente ? [
                    'tipo_documento' => $s->cliente->tipo_documento->value,
                    'documento' => $s->cliente->documento,
                    'nombres' => $s->cliente->nombres,
                ] : null,
                'producto' => $s->producto?->nombre,
                'canal_label' => $s->canal->label(),
                'agencia' => $s->agencia?->nombre,
                'analista' => $s->analista?->name,
                'monto' => (float) $s->monto,
                'plazo_meses' => $s->plazo_meses,
                'score_consultado' => $s->score_consultado,
                'estado' => $s->estado->value,
                'estado_label' => $s->estado->label(),
                'resultado_motor' => $s->resultado_motor?->value,
                'resultado_motor_label' => $s->resultado_motor?->label(),
                'requiere_senior' => (bool) $s->requiere_senior,
                'fecha_registro' => $s->fecha_registro?->format('d/m/Y H:i'),
                'fecha_limite' => $s->fecha_limite?->toIso8601String(),
                'fecha_limite_texto' => $s->fecha_limite?->format('d/m/Y H:i'),
                'vencida' => $s->estaVencida(),
                'puede_decidir' => $user->can('decidir', $s),
            ]);

        return Inertia::render('aprobaciones/index', [
            'solicitudes' => $solicitudes,
            'esSupervisor' => $esSupervisor,
            'esSenior' => $user->can('aprobaciones.monto_alto'),
            'filtros' => [
                'estado' => $estado,
                'solo_senior' => $soloSenior,
                'solo_vencidas' => $soloVencidas,
            ],
        ]);
    }

    public function show(Request $request, Solicitud $solicitud): Response
    {
        Gate::authorize('decidir', $solicitud);

        $solicitud->load([
            'cliente',
            'producto',
            'agencia:id,nombre',
            'registrador:id,name',
            'analista:id,name',
            'documentos.cargador:id,name',
            'evaluacionesMotor',
            'aprobaciones.usuario:id,name',
            'historial.usuario:id,name',
        ]);

        $ultimaEvaluacion = $solicitud->evaluacionesMotor->first();

        return Inertia::render('aprobaciones/show', [
            'solicitud' => [
                'id' => $solicitud->id,
                'codigo' => $solicitud->codigo,
                'producto' => [
                    'codigo' => $solicitud->producto->codigo,
                    'nombre' => $solicitud->producto->nombre,
                    'sla_horas' => $solicitud->producto->sla_horas,
                ],
                'cliente' => [
                    'tipo_documento' => $solicitud->cliente->tipo_documento->value,
                    'documento' => $solicitud->cliente->documento,
                    'nombres' => $solicitud->cliente->nombres,
                    'ingreso_mensual' => $solicitud->cliente->ingresoMensualNumerico(),
                    'score_crediticio' => $solicitud->cliente->score_crediticio,
                ],
                'canal_label' => $solicitud->canal->label(),
                'agencia' => $solicitud->agencia?->nombre,
                'registrador' => $solicitud->registrador?->name ?? 'Canal digital (simulador)',
                'analista' => $solicitud->analista?->name,
                'monto' => (float) $solicitud->monto,
                'plazo_meses' => $solicitud->plazo_meses,
                'cuota_estimada' => (float) $solicitud->cuota_estimada,
                'score_consultado' => $solicitud->score_consultado,
                'documentos_completos' => (bool) $solicitud->documentos_completos,
                'estado' => $solicitud->estado->value,
                'estado_label' => $solicitud->estado->label(),
                'requiere_senior' => (bool) $solicitud->requiere_senior,
                'fecha_registro' => $solicitud->fecha_registro?->format('d/m/Y H:i'),
                'fecha_limite' => $solicitud->fecha_limite?->toIso8601String(),
                'fecha_limite_texto' => $solicitud->fecha_limite?->format('d/m/Y H:i'),
                'vencida' => $solicitud->estaVencida(),
                'documentos' => $solicitud->documentos->map(fn ($d) => [
                    'id' => $d->id,
                    'tipo' => $d->tipo,
                    'nombre_original' => $d->nombre_original,
                    'tamano_kb' => (int) ceil($d->tamano / 1024),
                ])->values()->all(),
                'ultima_evaluacion_motor' => $ultimaEvaluacion ? [
                    'resultado' => $ultimaEvaluacion->resultado->value,
                    'resultado_label' => $ultimaEvaluacion->resultado->label(),
                    'reglas_disparadas' => $ultimaEvaluacion->reglas_disparadas,
                    'contexto' => $ultimaEvaluacion->contexto,
                    'created_at' => $ultimaEvaluacion->created_at?->format('d/m/Y H:i'),
                ] : null,
                'aprobaciones' => $solicitud->aprobaciones->map(fn ($ap) => [
                    'id' => $ap->id,
                    'usuario' => $ap->usuario?->name ?? 'Motor de reglas',
                    'origen' => $ap->origen,
                    'decision' => $ap->decision->value,
                    'decision_label' => $ap->decision->label(),
                    'comentario' => $ap->comentario,
                    'created_at' => $ap->created_at?->format('d/m/Y H:i'),
                ])->values()->all(),
                'historial' => $solicitud->historial->map(fn ($h) => [
                    'id' => $h->id,
                    'actor' => $h->usuario?->name ?? 'Sistema',
                    'actor_tipo' => $h->actor_tipo,
                    'estado_anterior' => $h->estado_anterior,
                    'estado_nuevo' => $h->estado_nuevo,
                    'comentario' => $h->comentario,
                    'created_at' => $h->created_at?->format('d/m/Y H:i:s'),
                ])->values()->all(),
            ],
            'motivosRechazo' => DecidirAprobacionRequest::MOTIVOS_RECHAZO,
        ]);
    }

    public function decidir(DecidirAprobacionRequest $request, Solicitud $solicitud): RedirectResponse
    {
        $data = $request->validated();
        $decision = DecisionAprobacion::from($data['decision']);

        try {
            $this->aprobacionService->decidir(
                $solicitud,
                $request->user(),
                $decision,
                $data['comentario'],
                $data['motivo_rechazo'] ?? null,
                $request->ip(),
            );
        } catch (TransicionInvalidaException $e) {
            return back()->with('error', $e->getMessage());
        }

        return to_route('aprobaciones.index')
            ->with('success', "Decisión '{$decision->label()}' registrada para {$solicitud->codigo}.");
    }
}
