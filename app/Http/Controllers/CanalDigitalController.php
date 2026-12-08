<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCanalDigitalRequest;
use App\Models\Producto;
use App\Services\SolicitudService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class CanalDigitalController extends Controller
{
    public function __construct(
        private readonly SolicitudService $solicitudService,
    ) {}

    public function index(): Response
    {
        $productos = Producto::query()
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
            ]);

        return Inertia::render('canal-digital/index', [
            'productos' => $productos,
            'confirmacion' => session('confirmacion_digital'),
        ]);
    }

    public function store(StoreCanalDigitalRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $solicitud = $this->solicitudService->registrar(
            [
                'canal' => $data['canal'],
                'producto_id' => $data['producto_id'],
                'monto' => $data['monto'],
                'plazo_meses' => $data['plazo_meses'],
                'documentos_completos' => (bool) ($data['documentos_completos'] ?? true),
                'comentario_inicial' => "Ingreso por simulador de canal digital ({$data['canal']}).",
                'cliente' => [
                    'tipo_documento' => $data['tipo_documento'],
                    'documento' => $data['documento'],
                    'nombres' => $data['nombres'],
                    'telefono' => $data['telefono'] ?? null,
                    'email' => $data['email'] ?? null,
                    'ingreso_mensual' => $data['ingreso_mensual'],
                    'score_crediticio' => $data['score_crediticio'] ?? 720,
                ],
            ],
            actor: null,
            documentosSubidos: [],
            ip: $request->ip(),
        );

        $solicitud = $this->solicitudService->procesarConMotor(
            $solicitud,
            actor: null,
            ip: $request->ip(),
        );

        return to_route('canal-digital.index')->with('confirmacion_digital', [
            'codigo' => $solicitud->codigo,
            'estado' => $solicitud->estado->value,
            'estado_label' => $solicitud->estado->label(),
            'canal' => $solicitud->canal->label(),
            'monto' => (float) $solicitud->monto,
            'cuota_estimada' => (float) $solicitud->cuota_estimada,
            'aprobacion_automatica' => (bool) $solicitud->aprobacion_automatica,
            'resultado_motor_label' => $solicitud->resultado_motor?->label(),
            'fecha_limite' => $solicitud->fecha_limite?->format('d/m/Y H:i'),
        ]);
    }
}
