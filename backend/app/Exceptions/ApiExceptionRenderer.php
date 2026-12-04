<?php

namespace App\Exceptions;

use App\Enums\CodigoError;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Traduce toda excepción de `api/*` al contrato `{message, code, errors?}`
 * (reglas/04). Nunca expone trazas ni SQL.
 */
class ApiExceptionRenderer
{
    public function __invoke(Throwable $e, Request $request): ?JsonResponse
    {
        if (! $request->is('api/*') || $e instanceof DominioException) {
            return null;
        }

        return match (true) {
            $e instanceof ValidationException => $this->respuesta(
                'Los datos enviados no son válidos.', CodigoError::Validacion, 422, $e->errors(),
            ),
            $e instanceof AuthenticationException => $this->respuesta(
                'Debe iniciar sesión.', CodigoError::NoAutenticado, 401,
            ),
            $e instanceof AuthorizationException => $this->desdeAutorizacion($e),
            $e instanceof ModelNotFoundException => $this->noEncontrado(),
            // Violación de UNIQUE/FK/CHECK que la capa 3 no anticipó (reglas/09, capa 4).
            $e instanceof QueryException && str_starts_with((string) $e->getCode(), '23') => $this->respuesta(
                'La operación entra en conflicto con datos existentes.', CodigoError::Conflicto, 409,
            ),
            $e instanceof HttpExceptionInterface => $this->desdeHttp($e),
            default => config('app.debug') ? null : $this->respuesta(
                'Ocurrió un error inesperado. Intente nuevamente.', CodigoError::ErrorInterno, 500,
            ),
        };
    }

    private function desdeAutorizacion(AuthorizationException $e): JsonResponse
    {
        return $e->status() === 404
            ? $this->noEncontrado()
            : $this->respuesta('No tiene permiso para realizar esta acción.', CodigoError::SinPermiso, 403);
    }

    private function desdeHttp(HttpExceptionInterface $e): JsonResponse
    {
        $status = $e->getStatusCode();

        return match ($status) {
            403 => $this->respuesta('No tiene permiso para realizar esta acción.', CodigoError::SinPermiso, 403),
            404 => $this->noEncontrado(),
            405 => $this->respuesta('Método no permitido.', CodigoError::MetodoNoPermitido, 405),
            419 => $this->respuesta('Su sesión expiró. Recargue la página.', CodigoError::CsrfVencido, 419),
            429 => $this->respuesta(
                'Demasiadas solicitudes. Espere un momento e intente nuevamente.',
                CodigoError::DemasiadasSolicitudes, 429,
            )->withHeaders($e->getHeaders()),
            default => $this->respuesta(
                $status >= 500 ? 'Ocurrió un error inesperado. Intente nuevamente.' : 'No se pudo procesar la solicitud.',
                $status >= 500 ? CodigoError::ErrorInterno : CodigoError::Conflicto,
                $status,
            ),
        };
    }

    private function noEncontrado(): JsonResponse
    {
        return $this->respuesta('El recurso solicitado no existe.', CodigoError::NoEncontrado, 404);
    }

    /** @param  array<string, array<int, string>>|null  $errors */
    private function respuesta(string $message, CodigoError $code, int $status, ?array $errors = null): JsonResponse
    {
        $cuerpo = ['message' => $message, 'code' => $code->value];

        if ($errors !== null) {
            $cuerpo['errors'] = $errors;
        }

        return response()->json($cuerpo, $status);
    }
}
