<?php

namespace App\Http\Controllers;

use App\Models\LineaBase;
use App\Services\IndicadorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class LineaBaseController extends Controller
{
    public function __construct(
        private readonly IndicadorService $indicadorService,
    ) {}

    public function update(Request $request, LineaBase $lineaBase): RedirectResponse
    {
        Gate::authorize('update', $lineaBase);

        $data = $request->validate([
            'valor' => ['required', 'numeric', 'min:0', 'max:100000'],
            'fuente' => ['nullable', 'string', 'max:255'],
            'es_supuesto' => ['boolean'],
        ]);

        $lineaBase->update([
            'valor' => $data['valor'],
            'fuente' => $data['fuente'] ?? $lineaBase->fuente,
            'es_supuesto' => (bool) ($data['es_supuesto'] ?? true),
            'actualizado_por' => $request->user()?->id,
        ]);

        $this->indicadorService->incrementarVersionCache();

        return back()->with('success', "Línea base '{$lineaBase->nombre}' actualizada.");
    }
}
