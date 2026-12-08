<?php

namespace App\Providers;

use App\Models\Actividad;
use App\Models\Cliente;
use App\Models\LineaBase;
use App\Models\Proceso;
use App\Models\Producto;
use App\Models\ReglaEvaluacion;
use App\Models\Solicitud;
use App\Models\User;
use App\Policies\ActividadPolicy;
use App\Policies\ClientePolicy;
use App\Policies\LineaBasePolicy;
use App\Policies\ProcesoPolicy;
use App\Policies\ProductoPolicy;
use App\Policies\ReglaEvaluacionPolicy;
use App\Policies\SolicitudPolicy;
use App\Policies\UsuarioPolicy;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->registerPolicies();
        $this->registerAuthListeners();
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        if (app()->isProduction()) {
            URL::forceScheme('https');
        }

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }

    protected function registerPolicies(): void
    {
        Gate::policy(User::class, UsuarioPolicy::class);
        Gate::policy(Cliente::class, ClientePolicy::class);
        Gate::policy(Producto::class, ProductoPolicy::class);
        Gate::policy(Proceso::class, ProcesoPolicy::class);
        Gate::policy(Solicitud::class, SolicitudPolicy::class);
        Gate::policy(Actividad::class, ActividadPolicy::class);
        Gate::policy(ReglaEvaluacion::class, ReglaEvaluacionPolicy::class);
        Gate::policy(LineaBase::class, LineaBasePolicy::class);
    }

    protected function registerAuthListeners(): void
    {
        Event::listen(Login::class, function (Login $event): void {
            if ($event->user instanceof User) {
                $event->user->forceFill(['ultimo_acceso_at' => now()])->saveQuietly();
            }
        });
    }
}
