<?php

namespace App\Exceptions;

use App\Enums\CodigoError;
use Illuminate\Http\JsonResponse;
use RuntimeException;

/**
 * Base de las excepciones de negocio (capa 3 de reglas/09). Se renderiza con el
 * contrato de error único de reglas/04.
 */
abstract class DominioException extends RuntimeException
{
    abstract public function status(): int;

    abstract public function codigo(): CodigoError;

    public function render(): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'code' => $this->codigo()->value,
        ], $this->status());
    }
}
