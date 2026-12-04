<?php

namespace App\Http\Middleware;

use App\Exceptions\AccesoDenegadoException;
use App\Models\Empresa;
use App\Models\User;
use App\Support\EmpresaActual;
use Closure;
use Illuminate\Http\Request;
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
        $empresa = $request->route('empresa');

        if ($empresa instanceof Empresa) {
            if (! $empresa->activa) {
                throw new NotFoundHttpException;
            }
        } else {
            $empresa = $this->empresaDelPersonal($request);
        }

        $this->empresaActual->establecer($empresa);

        try {
            return $next($request);
        } finally {
            // Evita que la empresa sobreviva a la petición en procesos de larga vida y pruebas.
            $this->empresaActual->limpiar();
        }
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
