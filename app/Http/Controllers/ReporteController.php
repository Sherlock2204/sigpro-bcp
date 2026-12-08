<?php

namespace App\Http\Controllers;

use App\Exports\DesempenoAnalistaExport;
use App\Exports\DesempenoCanalExport;
use App\Exports\DesempenoPeriodoExport;
use App\Exports\ReporteSbsExport;
use App\Http\Requests\ReporteFiltroRequest;
use App\Models\Agencia;
use App\Models\Producto;
use App\Models\User;
use App\Services\ReporteService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReporteController extends Controller
{
    public function __construct(
        private readonly ReporteService $reporteService,
    ) {}

    public function index(ReporteFiltroRequest $request): Response
    {
        $filtros = $request->filtrosNormalizados();
        $datos = $this->obtenerDatos($filtros);

        return Inertia::render('reportes/index', [
            'filtros' => $filtros,
            'datos' => $datos,
            'productos' => Producto::query()->orderBy('nombre')->get(['id', 'nombre']),
            'agencias' => Agencia::query()->orderBy('nombre')->get(['id', 'nombre']),
            'analistas' => User::query()
                ->role(['Analista de Riesgos', 'Supervisor'])
                ->orderBy('name')
                ->get(['id', 'name']),
            'esSoloAnalista' => $request->user()?->hasRole('Analista de Riesgos')
                && ! $request->user()?->can('solicitudes.ver_todas'),
        ]);
    }

    public function pdf(ReporteFiltroRequest $request): HttpResponse
    {
        $filtros = $request->filtrosNormalizados();
        $datos = $this->obtenerDatos($filtros);
        $tipo = $filtros['tipo'];

        $vista = match ($tipo) {
            'analista' => 'reportes.pdf.desempeno-analista',
            'canal' => 'reportes.pdf.desempeno-canal',
            'sbs' => 'reportes.pdf.sbs',
            default => 'reportes.pdf.desempeno-periodo',
        };

        $pdf = Pdf::loadView($vista, [
            'datos' => $datos,
            'generadoEn' => now()->format('d/m/Y H:i'),
            'generadoPor' => $request->user()?->name ?? 'Sistema',
        ])->setPaper('a4', $tipo === 'sbs' ? 'landscape' : 'portrait');

        $archivo = "sigpro-bcp-reporte-{$tipo}-".now()->format('Ymd-His').'.pdf';

        return $pdf->download($archivo);
    }

    public function excel(ReporteFiltroRequest $request): BinaryFileResponse
    {
        $filtros = $request->filtrosNormalizados();
        $datos = $this->obtenerDatos($filtros);
        $tipo = $filtros['tipo'];

        $export = match ($tipo) {
            'analista' => new DesempenoAnalistaExport($datos),
            'canal' => new DesempenoCanalExport($datos),
            'sbs' => new ReporteSbsExport($datos),
            default => new DesempenoPeriodoExport($datos),
        };

        $archivo = "sigpro-bcp-reporte-{$tipo}-".now()->format('Ymd-His').'.xlsx';

        return Excel::download($export, $archivo);
    }

    /**
     * @param  array<string, mixed>  $filtros
     * @return array<string, mixed>
     */
    private function obtenerDatos(array $filtros): array
    {
        return match ($filtros['tipo']) {
            'analista' => $this->reporteService->desempenoAnalista($filtros),
            'canal' => $this->reporteService->desempenoCanal($filtros),
            'sbs' => $this->reporteService->reporteTipoSbs($filtros),
            default => $this->reporteService->desempenoPeriodo($filtros),
        };
    }
}
