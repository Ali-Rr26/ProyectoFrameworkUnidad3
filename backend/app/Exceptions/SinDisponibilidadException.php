<?php

namespace App\Exceptions;

use App\Enums\CodigoError;

/** No hay mesa libre para la franja y el número de personas (o se la ganó otra reserva). */
class SinDisponibilidadException extends DominioException
{
    public function status(): int
    {
        return 409;
    }

    public function codigo(): CodigoError
    {
        return CodigoError::SinDisponibilidad;
    }
}
