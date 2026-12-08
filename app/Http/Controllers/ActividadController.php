<?php

namespace App\Http\Controllers;

use App\Enums\EstadoActividad;
use App\Enums\TipoActividad;
use App\Models\Actividad;
use App\Models\Solicitud;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ActividadController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Actividad::class);

        $user = $request->user();
        $puedeVerTodas = $user->canAny(['actividades.gestionar_todas', 'solicitudes.ver_todas']);
        $puedeReasignar = $user->can('actividades.gestionar_todas');

        $ambito = (string) $request->string('ambito', $puedeVerTodas ? 'todas' : 'mias');
        if (! $puedeVerTodas) {
            $ambito = 'mias';
        }

        $tipo = (string) $request->string('tipo');
        $estado = (string) $request->string('estado');
        $responsableId = (string) $request->string('responsable_id');
        $desde = (string) $request->string('desde');
        $hasta = (string) $request->string('hasta');
        $soloVencidas = $request->boolean('solo_vencidas');

        $query = Actividad::query()
            ->with([
                'solicitud:id,codigo,estado',
                'responsable:id,name',
                'completador:id,name',
            ])
            ->when($ambito === 'mias', fn ($q) => $q->asignadasA($user->id))
            ->when($tipo !== '', fn ($q) => $q->where('tipo', $tipo))
            ->when($estado !== '', fn ($q) => $q->where('estado', $estado))
            ->when($responsableId !== '' && $puedeVerTodas, fn ($q) => $q->where('responsable_id', (int) $responsableId))
            ->when($desde !== '', fn ($q) => $q->whereDate('fecha_limite', '>=', $desde))
            ->when($hasta !== '', fn ($q) => $q->whereDate('fecha_limite', '<=', $hasta))
            ->when($soloVencidas, fn ($q) => $q->vencidas())
            ->orderByRaw("CASE WHEN estado IN ('pendiente','en_progreso') THEN 0 ELSE 1 END")
            ->orderBy('fecha_limite');

        $actividades = $query
            ->paginate(15)
            ->withQueryString()
            ->through(function (Actividad $a) use ($user): array {
                $vencida = $a->estaVencida();
                $horasAtraso = $vencida ? (int) max(1, $a->fecha_limite->diffInHours(now())) : 0;

                return [
                    'id' => $a->id,
                    'solicitud_id' => $a->solicitud_id,
                    'solicitud_codigo' => $a->solicitud?->codigo,
                    'tipo' => $a->tipo->value,
                    'tipo_label' => $a->tipo->label(),
                    'titulo' => $a->titulo,
                    'responsable_id' => $a->responsable_id,
                    'responsable' => $a->responsable?->name ?? 'Sin asignar',
                    'estado' => $a->estado->value,
                    'estado_label' => $a->estado->label(),
                    'fecha_limite' => $a->fecha_limite?->format('d/m/Y H:i'),
                    'fecha_limite_input' => $a->fecha_limite?->format('Y-m-d\TH:i'),
                    'vencida' => $vencida,
                    'horas_atraso' => $horasAtraso,
                    'completada_en' => $a->completada_en?->format('d/m/Y H:i'),
                    'observacion' => $a->observacion,
                    'puede_gestionar' => $user->can('update', $a)
                        && in_array($a->estado, [EstadoActividad::Pendiente, EstadoActividad::EnProgreso], true),
                ];
            });

        $totalVencidas = Actividad::query()
            ->when($ambito === 'mias', fn ($q) => $q->asignadasA($user->id))
            ->vencidas()
            ->count();

        return Inertia::render('actividades/index', [
            'actividades' => $actividades,
            'totalVencidas' => $totalVencidas,
            'puedeVerTodas' => $puedeVerTodas,
            'puedeReasignar' => $puedeReasignar,
            'filtros' => [
                'ambito' => $ambito,
                'tipo' => $tipo,
                'estado' => $estado,
                'responsable_id' => $responsableId,
                'desde' => $desde,
                'hasta' => $hasta,
                'solo_vencidas' => $soloVencidas,
            ],
            'tipos' => array_map(
                fn (TipoActividad $t) => ['value' => $t->value, 'label' => $t->label()],
                TipoActividad::cases(),
            ),
            'estados' => array_map(
                fn (EstadoActividad $e) => ['value' => $e->value, 'label' => $e->label()],
                EstadoActividad::cases(),
            ),
            'responsables' => $puedeVerTodas
                ? User::query()->activos()->orderBy('name')->get(['id', 'name'])
                : [],
            'solicitudesActivas' => $puedeReasignar
                ? Solicitud::query()->orderByDesc('id')->limit(40)->get(['id', 'codigo'])
                : [],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can('actividades.gestionar_todas'), 403);

        $data = $request->validate([
            'solicitud_id' => ['required', 'integer', Rule::exists('solicitudes', 'id')],
            'tipo' => ['required', Rule::enum(TipoActividad::class)],
            'titulo' => ['required', 'string', 'max:160'],
            'responsable_id' => ['required', 'integer', Rule::exists('users', 'id')],
            'fecha_limite' => ['required', 'date'],
        ]);

        Actividad::create([
            ...$data,
            'estado' => EstadoActividad::Pendiente,
        ]);

        return back()->with('success', 'Actividad creada y asignada.');
    }

    public function iniciar(Actividad $actividad): RedirectResponse
    {
        Gate::authorize('update', $actividad);

        if ($actividad->estado !== EstadoActividad::Pendiente) {
            return back()->with('error', 'Solo se pueden iniciar actividades en estado pendiente.');
        }

        $actividad->update(['estado' => EstadoActividad::EnProgreso]);

        return back()->with('success', 'Actividad iniciada.');
    }

    public function completar(Request $request, Actividad $actividad): RedirectResponse
    {
        Gate::authorize('update', $actividad);

        if (! in_array($actividad->estado, [EstadoActividad::Pendiente, EstadoActividad::EnProgreso], true)) {
            return back()->with('error', 'La actividad ya se encuentra cerrada.');
        }

        $data = $request->validate([
            'observacion' => ['nullable', 'string', 'max:500'],
        ]);

        $actividad->update([
            'estado' => EstadoActividad::Completada,
            'completada_en' => now(),
            'completada_por' => $request->user()?->id,
            'observacion' => $data['observacion'] ?? $actividad->observacion,
        ]);

        return back()->with('success', 'Actividad marcada como completada.');
    }

    public function reasignar(Request $request, Actividad $actividad): RedirectResponse
    {
        Gate::authorize('reasignar', $actividad);

        $data = $request->validate([
            'responsable_id' => ['required', 'integer', Rule::exists('users', 'id')],
            'fecha_limite' => ['required', 'date'],
        ]);

        $actividad->update([
            'responsable_id' => $data['responsable_id'],
            'fecha_limite' => $data['fecha_limite'],
        ]);

        return back()->with('success', 'Actividad reasignada correctamente.');
    }
}
