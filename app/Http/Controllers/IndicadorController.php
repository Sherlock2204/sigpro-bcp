<?php

namespace App\Http\Controllers;

use App\Jobs\CalcularIndicadoresJob;
use App\Services\IndicadorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class IndicadorController extends Controller
{
    public function __construct(
        private readonly IndicadorService $indicadorService,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user?->can('indicadores.ver'), 403);

        $soloAnalistaId = ($user->hasRole('Analista de Riesgos') && ! $user->can('solicitudes.ver_todas'))
            ? $user->id
            : null;

        $resumen = $this->indicadorService->obtenerResumenDesdeSnapshots($soloAnalistaId);

        return Inertia::render('indicadores/index', [
            'resumen' => $resumen,
            'puedeRecalcular' => $user->can('indicadores.recalcular'),
            'puedeEditarBase' => $user->can('lineas_base.gestionar'),
            'soloPropio' => $soloAnalistaId !== null,
        ]);
    }

    public function recalcular(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can('indicadores.recalcular'), 403);

        CalcularIndicadoresJob::dispatchSync();

        return back()->with('success', 'Snapshots de indicadores recalculados y caché actualizada.');
    }
}
