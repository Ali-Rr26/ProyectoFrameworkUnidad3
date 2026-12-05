<?php

namespace App\Providers;

use App\Enums\Permiso;
use App\Models\BloqueoMesa;
use App\Models\Categoria;
use App\Models\CierreEspecial;
use App\Models\Mesa;
use App\Models\Producto;
use App\Models\User;
use App\Models\ZonaEnvio;
use App\Policies\CatalogoPolicy;
use App\Policies\ConfiguracionPolicy;
use App\Services\Envios\TarifaEnvio;
use App\Services\Envios\TarifaPorZona;
use App\Services\Pagos\Pasarela\PasarelaPago;
use App\Services\Pagos\Pasarela\PasarelaSimulada;
use App\Support\ContextoRls;
use App\Support\EmpresaActual;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Events\ConnectionEstablished;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Una instancia por petición o trabajo en cola (reglas/05, ResolveEmpresa).
        $this->app->scoped(EmpresaActual::class);
        $this->app->singleton(ContextoRls::class);

        // Pasarela simulada (spec §1.5); una real solo cambia este enlace.
        $this->app->bind(PasarelaPago::class, PasarelaSimulada::class);
        $this->app->bind(TarifaEnvio::class, TarifaPorZona::class);
    }

    public function boot(): void
    {
        Model::preventLazyLoading(! $this->app->isProduction());
        $this->activarRowLevelSecurity();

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

        // Una política para todo el catálogo de la empresa (mismas reglas, sin duplicar).
        foreach ([Categoria::class, Producto::class, Mesa::class, BloqueoMesa::class] as $modelo) {
            Gate::policy($modelo, CatalogoPolicy::class);
        }
        Gate::policy(CierreEspecial::class, ConfiguracionPolicy::class);
        Gate::policy(ZonaEnvio::class, ConfiguracionPolicy::class);

        // Grupo /api/plataforma: Gate::before lo concede solo al Superadmin.
        Gate::define('plataforma', fn (User $user): bool => false);
    }

    /**
     * Las peticiones HTTP trabajan con el rol sin BYPASSRLS (un superusuario ignoraría
     * RLS); la consola (migraciones, seeders, cola, scheduler) sigue con el dueño. La
     * empresa fijada se limpia al terminar cada petición y cada trabajo en cola.
     */
    private function activarRowLevelSecurity(): void
    {
        $rol = config('database.connections.pgsql.rls_role');

        if (is_string($rol) && preg_match('/^[a-z_][a-z0-9_]*$/', $rol) === 1 && ! $this->app->runningInConsole()) {
            Event::listen(ConnectionEstablished::class, function (ConnectionEstablished $evento) use ($rol): void {
                if ($evento->connection->getDriverName() === 'pgsql') {
                    $evento->connection->statement("SET ROLE {$rol}");
                }
            });
        }

        $limpiar = fn () => $this->app->make(ContextoRls::class)->limpiar();
        $this->app->terminating($limpiar);
        Queue::before($limpiar);
        Queue::after($limpiar);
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
