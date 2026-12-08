<?php

namespace App\Http\Controllers;

use App\Enums\CampoRegla;
use App\Enums\Canal;
use App\Enums\OperadorRegla;
use App\Enums\ResultadoMotor;
use App\Http\Requests\StoreReglaRequest;
use App\Models\Producto;
use App\Models\ReglaEvaluacion;
use App\Services\MotorReglasService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ReglaEvaluacionController extends Controller
{
    public function __construct(
        private readonly MotorReglasService $motorReglasService,
    ) {}

    public function index(): Response
    {
        Gate::authorize('viewAny', ReglaEvaluacion::class);

        /** @var Collection<string, Collection<int, ReglaEvaluacion>> $agrupadas */
        $agrupadas = ReglaEvaluacion::query()
            ->orderBy('prioridad')
            ->orderBy('grupo')
            ->orderBy('id')
            ->get()
            ->groupBy('grupo')
            ->sortBy(fn (Collection $items): int => (int) $items->min('prioridad'));

        $grupos = $agrupadas->map(function (Collection $items, string $codigo): array {
            /** @var ReglaEvaluacion $primera */
            $primera = $items->first();

            return [
                'grupo' => $codigo,
                'nombre' => $primera->nombre,
                'resultado' => $primera->resultado->value,
                'resultado_label' => $primera->resultado->label(),
                'prioridad' => $primera->prioridad,
                'activa' => (bool) $primera->activa,
                'condiciones' => $items->map(fn (ReglaEvaluacion $r): array => [
                    'id' => $r->id,
                    'campo' => $r->campo->value,
                    'campo_label' => $r->campo->label(),
                    'operador' => $r->operador->value,
                    'valor' => $r->valor,
                ])->values()->all(),
            ];
        })->values()->all();

        return Inertia::render('reglas/index', [
            'grupos' => $grupos,
            'campos' => array_map(
                fn (CampoRegla $c) => ['value' => $c->value, 'label' => $c->label(), 'tipo' => $c->tipo()],
                CampoRegla::cases(),
            ),
            'operadores' => array_map(
                fn (OperadorRegla $o) => ['value' => $o->value, 'label' => $o->label()],
                OperadorRegla::cases(),
            ),
            'resultados' => array_map(
                fn (ResultadoMotor $r) => ['value' => $r->value, 'label' => $r->label()],
                ResultadoMotor::cases(),
            ),
            'canales' => array_map(
                fn (Canal $c) => ['value' => $c->value, 'label' => $c->label()],
                Canal::cases(),
            ),
            'productos' => Producto::query()->orderBy('codigo')->get(['codigo', 'nombre']),
        ]);
    }

    public function store(StoreReglaRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $codigo = strtoupper($data['grupo']);

        DB::transaction(function () use ($data, $codigo): void {
            foreach ($data['condiciones'] as $condicion) {
                ReglaEvaluacion::create([
                    'grupo' => $codigo,
                    'nombre' => $data['nombre'],
                    'campo' => $condicion['campo'],
                    'operador' => $condicion['operador'],
                    'valor' => trim((string) $condicion['valor']),
                    'resultado' => $data['resultado'],
                    'prioridad' => (int) $data['prioridad'],
                    'activa' => (bool) ($data['activa'] ?? true),
                ]);
            }
        });

        return back()->with('success', "Regla {$codigo} registrada correctamente.");
    }

    public function update(StoreReglaRequest $request, string $grupo): RedirectResponse
    {
        $data = $request->validated();
        $grupoOriginal = strtoupper($grupo);
        $grupoNuevo = strtoupper($data['grupo']);

        DB::transaction(function () use ($data, $grupoOriginal, $grupoNuevo): void {
            ReglaEvaluacion::where('grupo', $grupoOriginal)->delete();

            foreach ($data['condiciones'] as $condicion) {
                ReglaEvaluacion::create([
                    'grupo' => $grupoNuevo,
                    'nombre' => $data['nombre'],
                    'campo' => $condicion['campo'],
                    'operador' => $condicion['operador'],
                    'valor' => trim((string) $condicion['valor']),
                    'resultado' => $data['resultado'],
                    'prioridad' => (int) $data['prioridad'],
                    'activa' => (bool) ($data['activa'] ?? true),
                ]);
            }
        });

        return back()->with('success', "Regla {$grupoNuevo} actualizada correctamente.");
    }

    public function toggle(string $grupo): RedirectResponse
    {
        Gate::authorize('viewAny', ReglaEvaluacion::class);

        $codigo = strtoupper($grupo);
        $primera = ReglaEvaluacion::where('grupo', $codigo)->firstOrFail();
        $nuevoEstado = ! $primera->activa;

        ReglaEvaluacion::where('grupo', $codigo)->update(['activa' => $nuevoEstado]);

        $texto = $nuevoEstado ? 'activada' : 'desactivada';

        return back()->with('success', "Regla {$codigo} {$texto} correctamente.");
    }

    public function destroy(string $grupo): RedirectResponse
    {
        Gate::authorize('viewAny', ReglaEvaluacion::class);

        $codigo = strtoupper($grupo);
        ReglaEvaluacion::where('grupo', $codigo)->delete();

        return back()->with('success', "Regla {$codigo} eliminada correctamente.");
    }

    public function probar(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', ReglaEvaluacion::class);

        $data = $request->validate([
            'monto' => ['required', 'numeric', 'min:0'],
            'score_crediticio' => ['required', 'integer', 'min:300', 'max:999'],
            'documentos_completos' => ['required', 'boolean'],
            'ratio_cuota_ingreso' => ['required', 'numeric', 'min:0', 'max:5'],
            'plazo_meses' => ['required', 'integer', 'min:1', 'max:360'],
            'canal' => ['required', 'string'],
            'producto' => ['required', 'string'],
        ]);

        $simulacion = $this->motorReglasService->simularContexto($data);

        return response()->json([
            'resultado' => $simulacion['resultado']->value,
            'resultado_label' => $simulacion['resultado']->label(),
            'regla_ganadora' => $simulacion['regla_ganadora'],
            'evaluacion_grupos' => $simulacion['evaluacion_grupos'],
            'contexto' => $simulacion['contexto'],
        ]);
    }
}
