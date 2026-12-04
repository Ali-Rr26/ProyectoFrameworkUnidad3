<?php

namespace App\Providers;

use App\Enums\Permiso;
use App\Models\User;
use App\Support\EmpresaActual;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Una instancia por petición o trabajo en cola (reglas/05, ResolveEmpresa).
        $this->app->scoped(EmpresaActual::class);
    }

    public function boot(): void
    {
        Model::preventLazyLoading(! $this->app->isProduction());

        Password::defaults(fn () => Password::min(8)->letters()->numbers());

        $this->definirPermisos();
        $this->definirLimitadores();
    }

    /** RBAC nativo (spec §4.9.6): una Gate por permiso; el Superadmin recibe todo. */
    private function definirPermisos(): void
    {
        Gate::before(fn (User $user): ?bool => $user->esSuperadmin() ? true : null);

        foreach (Permiso::cases() as $permiso) {
            Gate::define($permiso->value, fn (User $user): bool => $user->tienePermiso($permiso));
        }

        // Grupo /api/plataforma: Gate::before lo concede solo al Superadmin.
        Gate::define('plataforma', fn (User $user): bool => false);
    }

    /** Limitadores de reglas/05: credenciales por IP + correo, API por usuario o IP. */
    private function definirLimitadores(): void
    {
        RateLimiter::for('auth', fn (Request $request): Limit => Limit::perMinute(5)
            ->by(mb_strtolower((string) $request->input('email')).'|'.$request->ip()));

        RateLimiter::for('api', fn (Request $request): Limit => Limit::perMinute(60)
            ->by((string) ($request->user()?->getAuthIdentifier() ?? $request->ip())));
    }
}
