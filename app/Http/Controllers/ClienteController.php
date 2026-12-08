<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreClienteRequest;
use App\Http\Requests\UpdateClienteRequest;
use App\Models\Cliente;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ClienteController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Cliente::class);

        $buscar = trim((string) $request->string('buscar'));
        $puedeEditar = $request->user()?->can('create', Cliente::class) ?? false;

        $clientes = Cliente::query()
            ->withCount('solicitudes')
            ->when($buscar !== '', function ($q) use ($buscar): void {
                $q->where(function ($sub) use ($buscar): void {
                    $sub->where('documento', 'like', "%{$buscar}%")
                        ->orWhere('nombres', 'like', "%{$buscar}%")
                        ->orWhere('razon_social', 'like', "%{$buscar}%");
                });
            })
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString()
            ->through(fn (Cliente $c): array => [
                'id' => $c->id,
                'tipo_documento' => $c->tipo_documento->value,
                'documento' => $c->documento,
                'nombres' => $c->nombres,
                'razon_social' => $c->razon_social,
                'telefono' => $this->enmascararTelefono($c->telefono),
                'email' => $this->enmascararEmail($c->email),
                'score_crediticio' => $c->score_crediticio,
                'solicitudes_count' => $c->solicitudes_count,
            ]);

        return Inertia::render('clientes/index', [
            'clientes' => $clientes,
            'filtros' => ['buscar' => $buscar],
            'puedeGestionar' => $puedeEditar,
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Cliente::class);

        return Inertia::render('clientes/form', [
            'cliente' => null,
        ]);
    }

    public function store(StoreClienteRequest $request): RedirectResponse
    {
        $data = $request->validated();

        Cliente::create([
            ...$data,
            'ingreso_mensual' => (string) $data['ingreso_mensual'],
        ]);

        return to_route('clientes.index')->with('success', 'Cliente registrado en el maestro único (MDM).');
    }

    public function edit(Cliente $cliente): Response
    {
        Gate::authorize('update', $cliente);

        return Inertia::render('clientes/form', [
            'cliente' => [
                'id' => $cliente->id,
                'tipo_documento' => $cliente->tipo_documento->value,
                'documento' => $cliente->documento,
                'nombres' => $cliente->nombres,
                'razon_social' => $cliente->razon_social ?? '',
                'telefono' => $cliente->telefono ?? '',
                'email' => $cliente->email ?? '',
                'direccion' => $cliente->direccion ?? '',
                'ingreso_mensual' => $cliente->ingreso_mensual ?? '',
                'score_crediticio' => $cliente->score_crediticio,
                'fecha_nacimiento' => $cliente->fecha_nacimiento?->format('Y-m-d') ?? '',
            ],
        ]);
    }

    public function update(UpdateClienteRequest $request, Cliente $cliente): RedirectResponse
    {
        $data = $request->validated();

        $cliente->update([
            ...$data,
            'ingreso_mensual' => (string) $data['ingreso_mensual'],
        ]);

        return to_route('clientes.index')->with('success', 'Datos del cliente actualizados correctamente.');
    }

    public function buscar(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Cliente::class);

        $documento = trim((string) $request->string('documento'));
        if ($documento === '') {
            return response()->json(['cliente' => null]);
        }

        $cliente = Cliente::where('documento', $documento)->first();

        if (! $cliente) {
            return response()->json(['cliente' => null]);
        }

        return response()->json([
            'cliente' => [
                'id' => $cliente->id,
                'tipo_documento' => $cliente->tipo_documento->value,
                'documento' => $cliente->documento,
                'nombres' => $cliente->nombres,
                'razon_social' => $cliente->razon_social,
                'telefono' => $this->enmascararTelefono($cliente->telefono),
                'email' => $this->enmascararEmail($cliente->email),
                'ingreso_mensual' => $cliente->ingresoMensualNumerico(),
                'score_crediticio' => $cliente->score_crediticio,
            ],
        ]);
    }

    private function enmascararTelefono(?string $valor): ?string
    {
        if (! $valor) {
            return null;
        }
        $len = strlen($valor);
        if ($len <= 4) {
            return str_repeat('*', $len);
        }

        return substr($valor, 0, 2).str_repeat('*', $len - 4).substr($valor, -2);
    }

    private function enmascararEmail(?string $valor): ?string
    {
        if (! $valor || ! str_contains($valor, '@')) {
            return null;
        }
        [$local, $dominio] = explode('@', $valor, 2);
        $prefijo = substr($local, 0, min(2, strlen($local)));

        return $prefijo.'***@'.$dominio;
    }
}
