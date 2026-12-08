<?php

namespace App\Http\Controllers;

use App\Enums\Canal;
use App\Enums\EstadoSolicitud;
use App\Exceptions\TransicionInvalidaException;
use App\Http\Requests\StoreSolicitudRequest;
use App\Http\Requests\SubsanarSolicitudRequest;
use App\Models\Agencia;
use App\Models\Producto;
use App\Models\Solicitud;
use App\Models\User;
use App\Services\SolicitudService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SolicitudController extends Controller
{
    public function __construct(
        private readonly SolicitudService $solicitudService,
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Solicitud::class);

        $user = $request->user();
        $buscar = trim((string) $request->string('buscar'));
        $estado = (string) $request->string('estado');
        $canal = (string) $request->string('canal');
        $productoId = (string) $request->string('producto_id');
        $agenciaId = (string) $request->string('agencia_id');
        $analistaId = (string) $request->string('analista_id');
        $desde = (string) $request->string('desde');
        $hasta = (string) $request->string('hasta');
        $soloVencidas = $request->boolean('solo_vencidas');

        $query = Solicitud::query()
            ->with([
                'cliente:id,tipo_documento,documento,nombres',
                'producto:id,codigo,nombre',
                'agencia:id,codigo,nombre',
                'analista:id,name',
            ]);

        if (! $user->can('solicitudes.ver_todas')) {
            if ($user->can('solicitudes.ver_agencia')) {
                $query->deAgencia($user->agencia_id);
            } elseif ($user->can('solicitudes.ver_asignadas')) {
                $query->asignadasA($user->id);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        $solicitudes = $query
            ->when($buscar !== '', function ($q) use ($buscar): void {
                $q->where(function ($sub) use ($buscar): void {
                    $sub->where('codigo', 'like', "%{$buscar}%")
                        ->orWhereHas('cliente', function ($cq) use ($buscar): void {
                            $cq->where('documento', 'like', "%{$buscar}%")
                                ->orWhere('nombres', 'like', "%{$buscar}%");
                        });
                });
            })
            ->when($estado !== '', fn ($q) => $q->where('estado', $estado))
            ->when($canal !== '', fn ($q) => $q->where('canal', $canal))
            ->when($productoId !== '', fn ($q) => $q->where('producto_id', (int) $productoId))
            ->when($agenciaId !== '', fn ($q) => $q->where('agencia_id', (int) $agenciaId))
            ->when($analistaId !== '', fn ($q) => $q->where('analista_id', (int) $analistaId))
            ->when($desde !== '', fn ($q) => $q->whereDate('fecha_registro', '>=', $desde))
            ->when($hasta !== '', fn ($q) => $q->whereDate('fecha_registro', '<=', $hasta))
            ->when($soloVencidas, fn ($q) => $q->vencidas())
            ->orderByDesc('fecha_registro')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Solicitud $s): array => [
                'id' => $s->id,
                'codigo' => $s->codigo,
                'cliente' => $s->cliente ? [
                    'documento' => $s->cliente->documento,
                    'tipo_documento' => $s->cliente->tipo_documento->value,
                    'nombres' => $s->cliente->nombres,
                ] : null,
                'producto' => $s->producto?->nombre,
                'canal' => $s->canal->value,
                'canal_label' => $s->canal->label(),
                'agencia' => $s->agencia?->nombre,
                'analista' => $s->analista?->name,
                'monto' => (float) $s->monto,
                'plazo_meses' => $s->plazo_meses,
                'estado' => $s->estado->value,
                'estado_label' => $s->estado->label(),
                'requiere_senior' => (bool) $s->requiere_senior,
                'aprobacion_automatica' => (bool) $s->aprobacion_automatica,
                'fecha_registro' => $s->fecha_registro?->format('d/m/Y H:i'),
                'fecha_limite' => $s->fecha_limite?->toIso8601String(),
                'fecha_limite_texto' => $s->fecha_limite?->format('d/m/Y H:i'),
                'en_plazo' => $s->en_plazo,
                'vencida' => $s->estaVencida(),
            ]);

        return Inertia::render('solicitudes/index', [
            'solicitudes' => $solicitudes,
            'filtros' => [
                'buscar' => $buscar,
                'estado' => $estado,
                'canal' => $canal,
                'producto_id' => $productoId,
                'agencia_id' => $agenciaId,
                'analista_id' => $analistaId,
                'desde' => $desde,
                'hasta' => $hasta,
                'solo_vencidas' => $soloVencidas,
            ],
            'estados' => array_map(
                fn (EstadoSolicitud $e) => ['value' => $e->value, 'label' => $e->label()],
                EstadoSolicitud::cases(),
            ),
            'canales' => array_map(
                fn (Canal $c) => ['value' => $c->value, 'label' => $c->label()],
                Canal::cases(),
            ),
            'productos' => Producto::query()->orderBy('nombre')->get(['id', 'nombre']),
            'agencias' => Agencia::query()->orderBy('nombre')->get(['id', 'nombre']),
            'analistas' => User::query()
                ->role(['Analista de Riesgos', 'Supervisor'])
                ->orderBy('name')
                ->get(['id', 'name']),
        ]);
    }

    public function create(Request $request): Response
    {
        Gate::authorize('create', Solicitud::class);

        return Inertia::render('solicitudes/create', [
            'productos' => Producto::query()
                ->activos()
                ->orderBy('nombre')
                ->get([
                    'id',
                    'codigo',
                    'nombre',
                    'tasa_referencial_anual',
                    'sla_horas',
                    'monto_min',
                    'monto_max',
                    'plazo_max_meses',
                    'documentos_requeridos',
                ]),
            'agencias' => Agencia::query()->orderBy('nombre')->get(['id', 'codigo', 'nombre', 'ciudad']),
            'agenciaDefaultId' => $request->user()?->agencia_id,
        ]);
    }

    public function store(StoreSolicitudRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $documentosSubidos = $this->extraerArchivos($request);

        $solicitud = $this->solicitudService->registrar(
            $data,
            $request->user(),
            $documentosSubidos,
            $request->ip(),
        );

        if ($request->boolean('enviar_ahora', true)) {
            $solicitud = $this->solicitudService->enviarAEvaluacion(
                $solicitud,
                $request->user(),
                requiereSenior: (float) $solicitud->monto > 20000,
                comentario: 'Solicitud enviada a evaluación al registrarse.',
                ip: $request->ip(),
            );
        }

        return to_route('solicitudes.show', $solicitud)
            ->with('success', "Solicitud {$solicitud->codigo} registrada correctamente.");
    }

    public function show(Request $request, Solicitud $solicitud): Response
    {
        Gate::authorize('view', $solicitud);

        $user = $request->user();
        $solicitud->load([
            'proceso:id,codigo,nombre',
            'cliente',
            'producto',
            'agencia:id,codigo,nombre,ciudad',
            'registrador:id,name',
            'analista:id,name',
            'documentos.cargador:id,name',
            'actividades.responsable:id,name',
            'actividades.completador:id,name',
            'historial.usuario:id,name',
            'evaluacionesMotor',
            'aprobaciones.usuario:id,name',
        ]);

        $ultimaEvaluacion = $solicitud->evaluacionesMotor->first();

        return Inertia::render('solicitudes/show', [
            'solicitud' => [
                'id' => $solicitud->id,
                'codigo' => $solicitud->codigo,
                'proceso' => $solicitud->proceso?->only(['id', 'codigo', 'nombre']),
                'producto' => [
                    'id' => $solicitud->producto->id,
                    'codigo' => $solicitud->producto->codigo,
                    'nombre' => $solicitud->producto->nombre,
                    'sla_horas' => $solicitud->producto->sla_horas,
                    'documentos_requeridos' => $solicitud->producto->documentos_requeridos ?? [],
                ],
                'cliente' => [
                    'id' => $solicitud->cliente->id,
                    'tipo_documento' => $solicitud->cliente->tipo_documento->value,
                    'documento' => $solicitud->cliente->documento,
                    'nombres' => $solicitud->cliente->nombres,
                    'razon_social' => $solicitud->cliente->razon_social,
                    'telefono' => $this->enmascarar($solicitud->cliente->telefono),
                    'email' => $this->enmascararEmail($solicitud->cliente->email),
                    'ingreso_mensual' => $solicitud->cliente->ingresoMensualNumerico(),
                    'score_crediticio' => $solicitud->cliente->score_crediticio,
                ],
                'canal' => $solicitud->canal->value,
                'canal_label' => $solicitud->canal->label(),
                'agencia' => $solicitud->agencia?->nombre,
                'registrador' => $solicitud->registrador?->name ?? 'Canal digital (simulador)',
                'analista' => $solicitud->analista ? [
                    'id' => $solicitud->analista->id,
                    'name' => $solicitud->analista->name,
                ] : null,
                'monto' => (float) $solicitud->monto,
                'plazo_meses' => $solicitud->plazo_meses,
                'cuota_estimada' => (float) $solicitud->cuota_estimada,
                'score_consultado' => $solicitud->score_consultado,
                'documentos_completos' => (bool) $solicitud->documentos_completos,
                'estado' => $solicitud->estado->value,
                'estado_label' => $solicitud->estado->label(),
                'resultado_motor' => $solicitud->resultado_motor?->value,
                'resultado_motor_label' => $solicitud->resultado_motor?->label(),
                'requiere_senior' => (bool) $solicitud->requiere_senior,
                'aprobacion_automatica' => (bool) $solicitud->aprobacion_automatica,
                'fecha_registro' => $solicitud->fecha_registro?->format('d/m/Y H:i'),
                'fecha_limite' => $solicitud->fecha_limite?->toIso8601String(),
                'fecha_limite_texto' => $solicitud->fecha_limite?->format('d/m/Y H:i'),
                'fecha_decision' => $solicitud->fecha_decision?->format('d/m/Y H:i'),
                'fecha_desembolso' => $solicitud->fecha_desembolso?->format('d/m/Y H:i'),
                'en_plazo' => $solicitud->en_plazo,
                'vencida' => $solicitud->estaVencida(),
                'motivo_rechazo' => $solicitud->motivo_rechazo,
                'documentos' => $solicitud->documentos->map(fn ($d) => [
                    'id' => $d->id,
                    'tipo' => $d->tipo,
                    'nombre_original' => $d->nombre_original,
                    'tamano_kb' => (int) ceil($d->tamano / 1024),
                    'subido_por' => $d->cargador?->name ?? 'Sistema',
                    'created_at' => $d->created_at?->format('d/m/Y H:i'),
                ])->values()->all(),
                'actividades' => $solicitud->actividades->map(fn ($a) => [
                    'id' => $a->id,
                    'tipo' => $a->tipo->value,
                    'tipo_label' => $a->tipo->label(),
                    'titulo' => $a->titulo,
                    'responsable' => $a->responsable?->name ?? 'Sin asignar',
                    'estado' => $a->estado->value,
                    'estado_label' => $a->estado->label(),
                    'fecha_limite' => $a->fecha_limite?->format('d/m/Y H:i'),
                    'vencida' => $a->estaVencida(),
                    'completada_en' => $a->completada_en?->format('d/m/Y H:i'),
                    'observacion' => $a->observacion,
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
            'acciones' => [
                'puede_enviar' => $solicitud->estado === EstadoSolicitud::Registrada && $user->can('create', Solicitud::class),
                'puede_subsanar' => $solicitud->estado === EstadoSolicitud::Observada && $user->can('subsanar', $solicitud),
                'puede_desembolsar' => $solicitud->estado === EstadoSolicitud::Aprobada && $user->can('desembolsar', $solicitud),
                'puede_reasignar' => in_array($solicitud->estado, [EstadoSolicitud::EnEvaluacion, EstadoSolicitud::Subsanada], true)
                    && $user->can('reasignar', $solicitud),
                'puede_decidir' => in_array($solicitud->estado, [EstadoSolicitud::EnEvaluacion, EstadoSolicitud::Subsanada], true)
                    && $user->can('decidir', $solicitud),
            ],
            'analistasDisponibles' => $user->can('reasignar', $solicitud)
                ? User::query()
                    ->activos()
                    ->role(['Analista de Riesgos', 'Supervisor'])
                    ->orderBy('name')
                    ->get(['id', 'name'])
                : [],
        ]);
    }

    public function enviar(Request $request, Solicitud $solicitud): RedirectResponse
    {
        Gate::authorize('create', Solicitud::class);

        try {
            $this->solicitudService->enviarAEvaluacion(
                $solicitud,
                $request->user(),
                requiereSenior: (float) $solicitud->monto > 20000,
                ip: $request->ip(),
            );
        } catch (TransicionInvalidaException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Solicitud enviada a evaluación.');
    }

    public function subsanar(SubsanarSolicitudRequest $request, Solicitud $solicitud): RedirectResponse
    {
        $data = $request->validated();

        try {
            $this->solicitudService->subsanar(
                $solicitud,
                $request->user(),
                $data['comentario'],
                $this->extraerArchivos($request),
                $request->boolean('marcar_documentos_completos'),
                $request->ip(),
            );
        } catch (TransicionInvalidaException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Observaciones subsanadas. La solicitud retornó a evaluación.');
    }

    public function desembolsar(Request $request, Solicitud $solicitud): RedirectResponse
    {
        Gate::authorize('desembolsar', $solicitud);

        $data = $request->validate([
            'comentario' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $this->solicitudService->desembolsar(
                $solicitud,
                $request->user(),
                $data['comentario'] ?: 'Desembolso formalizado y ejecutado.',
                $request->ip(),
            );
        } catch (TransicionInvalidaException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Solicitud desembolsada correctamente.');
    }

    public function reasignar(Request $request, Solicitud $solicitud): RedirectResponse
    {
        Gate::authorize('reasignar', $solicitud);

        $data = $request->validate([
            'analista_id' => ['required', 'integer', Rule::exists('users', 'id')],
        ]);

        $nuevoAnalista = User::findOrFail($data['analista_id']);
        $this->solicitudService->reasignarAnalista($solicitud, $nuevoAnalista);

        return back()->with('success', "Solicitud reasignada a {$nuevoAnalista->name}.");
    }

    /**
     * @return array<int, array{tipo: string, archivo: UploadedFile}>
     */
    private function extraerArchivos(Request $request): array
    {
        $archivos = $request->file('archivos', []);
        $tipos = $request->input('archivos_tipos', []);
        $resultado = [];

        if (! is_array($archivos)) {
            return [];
        }

        foreach ($archivos as $idx => $archivo) {
            if ($archivo !== null) {
                $resultado[] = [
                    'tipo' => (string) ($tipos[$idx] ?? 'Documento adjunto'),
                    'archivo' => $archivo,
                ];
            }
        }

        return $resultado;
    }

    private function enmascarar(?string $valor): ?string
    {
        if (! $valor) {
            return null;
        }
        $len = strlen($valor);
        if ($len <= 4) {
            return str_repeat('*', $len);
        }

        return substr($valor, 0, 2).str_repeat('*', $len - 4).substr($valor, -2);
    }

    private function enmascararEmail(?string $valor): ?string
    {
        if (! $valor || ! str_contains($valor, '@')) {
            return null;
        }
        [$local, $dominio] = explode('@', $valor, 2);

        return substr($local, 0, min(2, strlen($local))).'***@'.$dominio;
    }
}
