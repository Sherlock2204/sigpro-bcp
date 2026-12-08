<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProductoRequest;
use App\Models\Producto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ProductoController extends Controller
{
    public function index(): Response
    {
        Gate::authorize('viewAny', Producto::class);

        $productos = Producto::query()
            ->withCount('solicitudes')
            ->orderBy('nombre')
            ->get()
            ->map(fn (Producto $p): array => [
                'id' => $p->id,
                'codigo' => $p->codigo,
                'nombre' => $p->nombre,
                'tasa_referencial_anual' => (float) $p->tasa_referencial_anual,
                'sla_horas' => $p->sla_horas,
                'monto_min' => (float) $p->monto_min,
                'monto_max' => (float) $p->monto_max,
                'plazo_max_meses' => $p->plazo_max_meses,
                'documentos_requeridos' => $p->documentos_requeridos ?? [],
                'activo' => (bool) $p->activo,
                'solicitudes_count' => $p->solicitudes_count,
            ]);

        return Inertia::render('productos/index', [
            'productos' => $productos,
        ]);
    }

    public function store(StoreProductoRequest $request): RedirectResponse
    {
        $data = $request->validated();

        Producto::create([
            ...$data,
            'codigo' => strtoupper($data['codigo']),
            'activo' => (bool) ($data['activo'] ?? true),
        ]);

        return back()->with('success', 'Producto crediticio registrado.');
    }

    public function update(StoreProductoRequest $request, Producto $producto): RedirectResponse
    {
        $data = $request->validated();

        $producto->update([
            ...$data,
            'codigo' => strtoupper($data['codigo']),
            'activo' => (bool) ($data['activo'] ?? true),
        ]);

        return back()->with('success', 'Producto crediticio actualizado.');
    }

    public function toggleActive(Producto $producto): RedirectResponse
    {
        Gate::authorize('update', $producto);

        $producto->update(['activo' => ! $producto->activo]);

        return back()->with('success', 'Estado del producto actualizado.');
    }
}
