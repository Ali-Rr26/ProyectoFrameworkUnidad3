<?php

namespace App\Exceptions;

use App\Enums\CodigoError;
use App\Enums\EstadoPedido;
use App\Enums\EstadoReserva;

/** Transición de estado no listada en la spec §1.3 → 409. */
class TransicionNoPermitidaException extends DominioException
{
    public static function pedido(EstadoPedido $de, EstadoPedido $a): self
    {
        return new self("El pedido no puede pasar de «{$de->etiqueta()}» a «{$a->etiqueta()}».");
    }

    public static function reserva(EstadoReserva $de, EstadoReserva $a): self
    {
        return new self("La reserva no puede pasar de «{$de->etiqueta()}» a «{$a->etiqueta()}».");
    }

    public function status(): int
    {
        return 409;
    }

    public function codigo(): CodigoError
    {
        return CodigoError::TransicionNoPermitida;
    }
}
