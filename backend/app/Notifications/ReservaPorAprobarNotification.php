<?php

namespace App\Notifications;

use App\Models\Reserva;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Aviso a los Supervisores de la empresa: grupo grande pendiente de aprobación. */
class ReservaPorAprobarNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly Reserva $reserva)
    {
        $this->afterCommit();
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $reserva = $this->reserva->loadMissing('empresa');
        $cuando = $reserva->inicio->setTimezone($reserva->empresa->zona_horaria)->format('d/m/Y H:i');

        return (new MailMessage)
            ->subject("Reserva {$reserva->codigo} por aprobar")
            ->line("Grupo de {$reserva->personas} personas para el {$cuando}. Asigne mesas o rechácela desde el panel.");
    }
}
