<?php

namespace App\Events;

use App\Enums\EstadoReserva;
use App\Models\Reserva;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/** Se despacha tras el commit: los correos nunca salen de un rollback. `de` null = creada. */
class ReservaCambioDeEstado implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public readonly Reserva $reserva,
        public readonly ?EstadoReserva $de,
        public readonly EstadoReserva $a,
        public readonly ?string $motivo = null,
    ) {}
}
