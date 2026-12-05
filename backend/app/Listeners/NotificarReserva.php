<?php

namespace App\Listeners;

use App\Enums\EstadoReserva;
use App\Enums\Rol;
use App\Events\ReservaCambioDeEstado;
use App\Models\User;
use App\Notifications\EstadoReservaNotification;
use App\Notifications\ReservaPorAprobarNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Notification;

/** Correos de reserva (spec §1.6): al cliente y, si es grupo grande, a los Supervisores. */
class NotificarReserva
{
    private const AL_CLIENTE = [
        EstadoReserva::Confirmada, EstadoReserva::Pendiente, EstadoReserva::Rechazada,
        EstadoReserva::Cancelada, EstadoReserva::NoAsistio,
    ];

    public function handle(ReservaCambioDeEstado $event): void
    {
        $reserva = $event->reserva->loadMissing('cliente');

        if (in_array($event->a, self::AL_CLIENTE, true)) {
            $reserva->cliente->notify(new EstadoReservaNotification($reserva, $event->a, $event->motivo));
        }

        if ($event->de === null && $event->a === EstadoReserva::Pendiente) {
            $supervisores = User::query()
                ->where('empresa_id', $reserva->empresa_id)->where('is_active', true)
                ->whereHas('role', fn (Builder $q) => $q->where('slug', Rol::Supervisor->value))
                ->get();

            Notification::send($supervisores, new ReservaPorAprobarNotification($reserva));
        }
    }
}
