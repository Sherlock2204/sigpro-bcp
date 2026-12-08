<?php

namespace App\Http\Middleware;

use App\Enums\EstadoSolicitud;
use App\Models\Actividad;
use App\Models\Solicitud;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'agencia_id' => $user->agencia_id,
                    'activo' => (bool) $user->activo,
                    'email_verified_at' => $user->email_verified_at,
                    'two_factor_enabled' => ! is_null($user->two_factor_confirmed_at),
                    'created_at' => $user->created_at,
                    'updated_at' => $user->updated_at,
                ] : null,
                'roles' => $user ? $user->getRoleNames()->values()->all() : [],
                'permissions' => $user ? $user->getAllPermissions()->pluck('name')->values()->all() : [],
            ],
            'demo' => [
                'activo' => (bool) config('sigpro.modo_demo'),
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
            'contadores' => fn () => $user ? [
                'actividades_vencidas' => $user->can('actividades.gestionar_todas')
                    ? Actividad::vencidas()->count()
                    : Actividad::asignadasA($user->id)->vencidas()->count(),
                'aprobaciones_pendientes' => $user->can('aprobaciones.decidir')
                    ? Solicitud::query()
                        ->whereIn('estado', [EstadoSolicitud::EnEvaluacion->value, EstadoSolicitud::Subsanada->value])
                        ->when(! $user->can('solicitudes.ver_todas'), fn ($q) => $q->where('analista_id', $user->id))
                        ->count()
                    : 0,
            ] : ['actividades_vencidas' => 0, 'aprobaciones_pendientes' => 0],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
