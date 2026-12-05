<?php

namespace App\Exceptions;

use App\Enums\CodigoError;

/** El PDF del pedido aún no existe: el pedido no está confirmado o la cola no lo generó. */
class ComprobanteEnProcesoException extends DominioException
{
    public function status(): int
    {
        return 409;
    }

    public function codigo(): CodigoError
    {
        return CodigoError::ComprobanteEnProceso;
    }
}
