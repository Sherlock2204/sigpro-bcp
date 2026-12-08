<?php

namespace App\Http\Controllers;

use App\Models\CategoriaProceso;
use App\Models\Proceso;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CategoriaProcesoController extends Controller
{
    public function index(): Response
    {
        Gate::authorize('create', Proceso::class);

        $categorias = CategoriaProceso::query()
            ->withCount('procesos')
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'descripcion']);

        return Inertia::render('categorias/index', [
            'categorias' => $categorias,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Proceso::class);

        $data = $request->validate([
            'nombre' => ['required', 'string', 'max:100', Rule::unique('categorias_proceso', 'nombre')],
            'descripcion' => ['nullable', 'string', 'max:500'],
        ]);

        CategoriaProceso::create($data);

        return back()->with('success', 'Categoría creada correctamente.');
    }

    public function update(Request $request, CategoriaProceso $categoria): RedirectResponse
    {
        Gate::authorize('create', Proceso::class);

        $data = $request->validate([
            'nombre' => ['required', 'string', 'max:100', Rule::unique('categorias_proceso', 'nombre')->ignore($categoria->id)],
            'descripcion' => ['nullable', 'string', 'max:500'],
        ]);

        $categoria->update($data);

        return back()->with('success', 'Categoría actualizada correctamente.');
    }

    public function destroy(CategoriaProceso $categoria): RedirectResponse
    {
        Gate::authorize('create', Proceso::class);

        if ($categoria->procesos()->exists()) {
            return back()->with('error', 'No se puede eliminar una categoría con procesos asociados.');
        }

        $categoria->delete();

        return back()->with('success', 'Categoría eliminada correctamente.');
    }
}
