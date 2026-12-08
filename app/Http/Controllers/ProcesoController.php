<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePasoProcesoRequest;
use App\Http\Requests\StoreProcesoRequest;
use App\Http\Requests\UpdateProcesoRequest;
use App\Models\CategoriaProceso;
use App\Models\PasoProceso;
use App\Models\Proceso;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProcesoController extends Controller
{
    public const DOMINIOS_TOGAF = ['Negocio', 'Datos', 'Aplicaciones', 'Tecnología'];

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Proceso::class);

        $buscar = trim((string) $request->string('buscar'));
        $categoriaId = (string) $request->string('categoria_id');
        $dominio = (string) $request->string('dominio_togaf');

        $procesos = Proceso::query()
            ->with(['categoria:id,nombre', 'responsable:id,name'])
            ->withCount(['pasos', 'solicitudes'])
            ->when($buscar !== '', function ($q) use ($buscar): void {
                $q->where(function ($sub) use ($buscar): void {
                    $sub->where('codigo', 'like', "%{$buscar}%")
                        ->orWhere('nombre', 'like', "%{$buscar}%")
                        ->orWhere('objetivo', 'like', "%{$buscar}%");
                });
            })
            ->when($categoriaId !== '', fn ($q) => $q->where('categoria_id', (int) $categoriaId))
            ->when($dominio !== '', fn ($q) => $q->where('dominio_togaf', $dominio))
            ->orderBy('codigo')
            ->get()
            ->map(fn (Proceso $p): array => [
                'id' => $p->id,
                'codigo' => $p->codigo,
                'nombre' => $p->nombre,
                'categoria' => $p->categoria?->nombre,
                'categoria_id' => $p->categoria_id,
                'dominio_togaf' => $p->dominio_togaf,
                'objetivo' => $p->objetivo,
                'responsable' => $p->responsable?->name,
                'version' => $p->version,
                'estado' => $p->estado,
                'tiene_documento' => ! empty($p->documento_path),
                'pasos_count' => $p->pasos_count,
                'solicitudes_count' => $p->solicitudes_count,
            ]);

        return Inertia::render('procesos/index', [
            'procesos' => $procesos,
            'categorias' => CategoriaProceso::query()->orderBy('nombre')->get(['id', 'nombre']),
            'dominios' => self::DOMINIOS_TOGAF,
            'filtros' => [
                'buscar' => $buscar,
                'categoria_id' => $categoriaId,
                'dominio_togaf' => $dominio,
            ],
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Proceso::class);

        return Inertia::render('procesos/form', [
            'proceso' => null,
            'categorias' => CategoriaProceso::query()->orderBy('nombre')->get(['id', 'nombre']),
            'responsables' => User::query()->activos()->orderBy('name')->get(['id', 'name']),
            'dominios' => self::DOMINIOS_TOGAF,
        ]);
    }

    public function store(StoreProcesoRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $documentoPath = null;

        if ($request->hasFile('documento')) {
            $documentoPath = $request->file('documento')->store('procesos', 'local');
        }

        $proceso = Proceso::create([
            'codigo' => strtoupper($data['codigo']),
            'nombre' => $data['nombre'],
            'categoria_id' => $data['categoria_id'],
            'dominio_togaf' => $data['dominio_togaf'],
            'objetivo' => $data['objetivo'],
            'descripcion' => $data['descripcion'] ?? null,
            'responsable_id' => $data['responsable_id'] ?? null,
            'version' => $data['version'],
            'estado' => $data['estado'],
            'documento_path' => $documentoPath,
        ]);

        return to_route('procesos.show', $proceso)->with('success', 'Proceso registrado correctamente.');
    }

    public function show(Proceso $proceso): Response
    {
        Gate::authorize('view', $proceso);

        $proceso->load(['categoria:id,nombre', 'responsable:id,name', 'pasos']);

        return Inertia::render('procesos/show', [
            'proceso' => [
                'id' => $proceso->id,
                'codigo' => $proceso->codigo,
                'nombre' => $proceso->nombre,
                'categoria' => $proceso->categoria?->nombre,
                'dominio_togaf' => $proceso->dominio_togaf,
                'objetivo' => $proceso->objetivo,
                'descripcion' => $proceso->descripcion,
                'responsable' => $proceso->responsable?->name,
                'version' => $proceso->version,
                'estado' => $proceso->estado,
                'tiene_documento' => ! empty($proceso->documento_path),
                'documento_nombre' => $proceso->documento_path ? basename($proceso->documento_path) : null,
                'pasos' => $proceso->pasos->map(fn (PasoProceso $paso): array => [
                    'id' => $paso->id,
                    'orden' => $paso->orden,
                    'nombre' => $paso->nombre,
                    'descripcion' => $paso->descripcion,
                    'rol_responsable' => $paso->rol_responsable,
                    'entradas' => $paso->entradas,
                    'salidas' => $paso->salidas,
                    'sla_horas' => $paso->sla_horas,
                    'automatizado' => (bool) $paso->automatizado,
                    'situacion_as_is' => $paso->situacion_as_is,
                    'mejora_to_be' => $paso->mejora_to_be,
                ])->values()->all(),
            ],
        ]);
    }

    public function edit(Proceso $proceso): Response
    {
        Gate::authorize('update', $proceso);

        return Inertia::render('procesos/form', [
            'proceso' => [
                'id' => $proceso->id,
                'codigo' => $proceso->codigo,
                'nombre' => $proceso->nombre,
                'categoria_id' => $proceso->categoria_id,
                'dominio_togaf' => $proceso->dominio_togaf,
                'objetivo' => $proceso->objetivo,
                'descripcion' => $proceso->descripcion ?? '',
                'responsable_id' => $proceso->responsable_id,
                'version' => $proceso->version,
                'estado' => $proceso->estado,
                'tiene_documento' => ! empty($proceso->documento_path),
            ],
            'categorias' => CategoriaProceso::query()->orderBy('nombre')->get(['id', 'nombre']),
            'responsables' => User::query()->activos()->orderBy('name')->get(['id', 'name']),
            'dominios' => self::DOMINIOS_TOGAF,
        ]);
    }

    public function update(UpdateProcesoRequest $request, Proceso $proceso): RedirectResponse
    {
        $data = $request->validated();
        $documentoPath = $proceso->documento_path;

        if ($request->hasFile('documento')) {
            if ($documentoPath && Storage::disk('local')->exists($documentoPath)) {
                Storage::disk('local')->delete($documentoPath);
            }
            $documentoPath = $request->file('documento')->store('procesos', 'local');
        }

        $proceso->update([
            'codigo' => strtoupper($data['codigo']),
            'nombre' => $data['nombre'],
            'categoria_id' => $data['categoria_id'],
            'dominio_togaf' => $data['dominio_togaf'],
            'objetivo' => $data['objetivo'],
            'descripcion' => $data['descripcion'] ?? null,
            'responsable_id' => $data['responsable_id'] ?? null,
            'version' => $data['version'],
            'estado' => $data['estado'],
            'documento_path' => $documentoPath,
        ]);

        return to_route('procesos.show', $proceso)->with('success', 'Proceso actualizado correctamente.');
    }

    public function destroy(Proceso $proceso): RedirectResponse
    {
        Gate::authorize('delete', $proceso);

        if ($proceso->solicitudes()->exists()) {
            return back()->with('error', 'No se puede eliminar un proceso que ya tiene solicitudes registradas.');
        }

        if ($proceso->documento_path && Storage::disk('local')->exists($proceso->documento_path)) {
            Storage::disk('local')->delete($proceso->documento_path);
        }

        $proceso->delete();

        return to_route('procesos.index')->with('success', 'Proceso eliminado correctamente.');
    }

    public function descargarDocumento(Proceso $proceso): StreamedResponse
    {
        Gate::authorize('view', $proceso);

        abort_unless($proceso->documento_path && Storage::disk('local')->exists($proceso->documento_path), 404);

        return Storage::disk('local')->download($proceso->documento_path);
    }

    public function storePaso(StorePasoProcesoRequest $request, Proceso $proceso): RedirectResponse
    {
        $proceso->pasos()->create([
            ...$request->validated(),
            'automatizado' => (bool) ($request->validated()['automatizado'] ?? false),
        ]);

        return back()->with('success', 'Paso agregado al proceso.');
    }

    public function updatePaso(StorePasoProcesoRequest $request, Proceso $proceso, PasoProceso $paso): RedirectResponse
    {
        abort_unless($paso->proceso_id === $proceso->id, 404);

        $paso->update([
            ...$request->validated(),
            'automatizado' => (bool) ($request->validated()['automatizado'] ?? false),
        ]);

        return back()->with('success', 'Paso actualizado correctamente.');
    }

    public function destroyPaso(Proceso $proceso, PasoProceso $paso): RedirectResponse
    {
        Gate::authorize('update', $proceso);
        abort_unless($paso->proceso_id === $proceso->id, 404);

        $paso->delete();

        return back()->with('success', 'Paso eliminado del proceso.');
    }
}
