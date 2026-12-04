<?php

namespace App\Http\Middleware;

use App\Exceptions\AccesoDenegadoException;
use App\Models\Empresa;
use App\Models\User;
use App\Support\EmpresaActual;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Único middleware propio aprobado (reglas/05). Establece la empresa de la petición:
 * - Rutas con `{empresa:slug}`: la empresa de la URL; inexistente o suspendida → 404.
 * - Zona del personal: siempre `user.empresa_id`; cualquier empresa enviada se ignora.
 */
class ResolveEmpresa
{
    public function __construct(private readonly EmpresaActual $empresaActual) {}

    public function handle(Request $request, Closure $next): Response
    {
        $empresa = $request->route()?->hasParameter('empresa')
            ? $this->empresaDeLaRuta($request)
            : $this->empresaDelPersonal($request);

        $this->empresaActual->establecer($empresa);

        try {
            return $next($request);
        } finally {
            // Evita que la empresa sobreviva a la petición en procesos de larga vida y pruebas.
            $this->empresaActual->limpiar();
        }
    }

    /**
     * `{empresa:slug}` de la URL. Se resuelve aquí si el controlador no la enlazó, para
     * no depender de la firma de cada acción; inexistente o suspendida → 404.
     */
    private function empresaDeLaRuta(Request $request): Empresa
    {
        /** @var Route $ruta */
        $ruta = $request->route();
        $empresa = $ruta->parameter('empresa');

        if (! $empresa instanceof Empresa) {
            $empresa = Empresa::query()->where($ruta->bindingFieldFor('empresa') ?? 'slug', $empresa)->first();
            $ruta->setParameter('empresa', $empresa);
        }

        if ($empresa === null || ! $empresa->activa) {
            throw new NotFoundHttpException;
        }

        return $empresa;
    }

    private function empresaDelPersonal(Request $request): Empresa
    {
        /** @var User $user */
        $user = $request->user();
        $empresa = $user->loadMissing('empresa')->empresa;

        if ($empresa === null) {
            throw AccesoDenegadoException::sinEmpresa();
        }

        if (! $empresa->activa) {
            throw AccesoDenegadoException::empresaSuspendida();
        }

        return $empresa;
    }
}
