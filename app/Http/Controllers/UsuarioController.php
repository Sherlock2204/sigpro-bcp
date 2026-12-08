<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUsuarioRequest;
use App\Http\Requests\UpdateUsuarioRequest;
use App\Models\Agencia;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

class UsuarioController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', User::class);

        $buscar = trim((string) $request->string('buscar'));
        $rol = (string) $request->string('rol');
        $estado = (string) $request->string('estado');

        $usuarios = User::query()
            ->with(['roles:id,name', 'permissions:id,name', 'agencia:id,codigo,nombre,ciudad'])
            ->when($buscar !== '', function ($query) use ($buscar): void {
                $query->where(function ($q) use ($buscar): void {
                    $q->where('name', 'like', "%{$buscar}%")
                        ->orWhere('email', 'like', "%{$buscar}%");
                });
            })
            ->when($rol !== '', function ($query) use ($rol): void {
                if ($rol === 'sin_rol') {
                    $query->doesntHave('roles');
                } else {
                    $query->role($rol);
                }
            })
            ->when($estado === 'activos', fn ($q) => $q->where('activo', true))
            ->when($estado === 'inactivos', fn ($q) => $q->where('activo', false))
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString()
            ->through(fn (User $u): array => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'activo' => (bool) $u->activo,
                'rol' => $u->roles->first()?->name,
                'es_senior' => $u->permissions->contains('name', 'aprobaciones.monto_alto'),
                'agencia' => $u->agencia ? [
                    'id' => $u->agencia->id,
                    'codigo' => $u->agencia->codigo,
                    'nombre' => $u->agencia->nombre,
                ] : null,
                'two_factor_enabled' => ! is_null($u->two_factor_confirmed_at),
                'ultimo_acceso_at' => $u->ultimo_acceso_at?->format('d/m/Y H:i'),
                'created_at' => $u->created_at?->format('d/m/Y'),
            ]);

        return Inertia::render('usuarios/index', [
            'usuarios' => $usuarios,
            'filtros' => [
                'buscar' => $buscar,
                'rol' => $rol,
                'estado' => $estado,
            ],
            'roles' => Role::query()->orderBy('name')->pluck('name')->values()->all(),
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', User::class);

        return Inertia::render('usuarios/form', [
            'usuario' => null,
            'roles' => Role::query()->orderBy('name')->pluck('name')->values()->all(),
            'agencias' => Agencia::query()->orderBy('nombre')->get(['id', 'codigo', 'nombre', 'ciudad']),
        ]);
    }

    public function store(StoreUsuarioRequest $request): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data): void {
            $usuario = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'agencia_id' => $data['agencia_id'] ?? null,
                'activo' => (bool) ($data['activo'] ?? true),
                'email_verified_at' => now(),
            ]);

            $usuario->syncRoles([$data['rol']]);

            if ($data['rol'] === 'Analista de Riesgos' && ! empty($data['es_senior'])) {
                $usuario->givePermissionTo('aprobaciones.monto_alto');
            }
        });

        return to_route('usuarios.index')->with('success', 'Usuario creado correctamente.');
    }

    public function edit(User $usuario): Response
    {
        Gate::authorize('update', $usuario);

        $usuario->load(['roles:id,name', 'permissions:id,name']);

        return Inertia::render('usuarios/form', [
            'usuario' => [
                'id' => $usuario->id,
                'name' => $usuario->name,
                'email' => $usuario->email,
                'agencia_id' => $usuario->agencia_id,
                'activo' => (bool) $usuario->activo,
                'rol' => $usuario->roles->first()?->name ?? '',
                'es_senior' => $usuario->permissions->contains('name', 'aprobaciones.monto_alto'),
            ],
            'roles' => Role::query()->orderBy('name')->pluck('name')->values()->all(),
            'agencias' => Agencia::query()->orderBy('nombre')->get(['id', 'codigo', 'nombre', 'ciudad']),
        ]);
    }

    public function update(UpdateUsuarioRequest $request, User $usuario): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data, $usuario, $request): void {
            $payload = [
                'name' => $data['name'],
                'email' => $data['email'],
                'agencia_id' => $data['agencia_id'] ?? null,
                'activo' => $usuario->id === $request->user()?->id
                    ? true
                    : (bool) ($data['activo'] ?? false),
            ];

            if (! empty($data['password'])) {
                $payload['password'] = $data['password'];
            }

            $usuario->update($payload);
            $usuario->syncRoles([$data['rol']]);

            if ($data['rol'] === 'Analista de Riesgos' && ! empty($data['es_senior'])) {
                $usuario->givePermissionTo('aprobaciones.monto_alto');
            } else {
                $usuario->revokePermissionTo('aprobaciones.monto_alto');
            }
        });

        return to_route('usuarios.index')->with('success', 'Usuario actualizado correctamente.');
    }

    public function toggleActive(User $usuario): RedirectResponse
    {
        Gate::authorize('toggleActive', $usuario);

        $usuario->update(['activo' => ! $usuario->activo]);

        $estadoTexto = $usuario->activo ? 'activado' : 'desactivado';

        return back()->with('success', "Usuario {$estadoTexto} correctamente.");
    }
}
