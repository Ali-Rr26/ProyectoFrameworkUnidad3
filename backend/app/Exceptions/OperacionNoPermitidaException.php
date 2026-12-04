<?php

namespace App\Exceptions;

use App\Enums\CodigoError;

/** Regla de negocio que impide la operación aunque el usuario tenga el permiso. */
class OperacionNoPermitidaException extends DominioException
{
    public function status(): int
    {
        return 409;
    }

    public function codigo(): CodigoError
    {
        return CodigoError::OperacionNoPermitida;
    }
}
