<?php

namespace App\Http\Controllers;

use App\Models\DocumentoSolicitud;
use App\Models\Solicitud;
use App\Services\SolicitudService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentoSolicitudController extends Controller
{
    public function __construct(
        private readonly SolicitudService $solicitudService,
    ) {}

    public function store(Request $request, Solicitud $solicitud): RedirectResponse
    {
        Gate::authorize('subsanar', $solicitud);

        $data = $request->validate([
            'tipo' => ['required', 'string', 'max:60'],
            'archivo' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $this->solicitudService->guardarDocumentos(
            $solicitud,
            [['tipo' => $data['tipo'], 'archivo' => $request->file('archivo')]],
            $request->user(),
        );

        $this->solicitudService->recalcularDocumentosCompletos($solicitud);

        return back()->with('success', 'Documento adjuntado al expediente.');
    }

    public function descargar(Solicitud $solicitud, DocumentoSolicitud $documento): StreamedResponse
    {
        Gate::authorize('view', $solicitud);
        abort_unless($documento->solicitud_id === $solicitud->id, 404);
        abort_unless(Storage::disk('local')->exists($documento->ruta), 404);

        return Storage::disk('local')->download($documento->ruta, $documento->nombre_original);
    }
}
