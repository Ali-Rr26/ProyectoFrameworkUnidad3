<?php

namespace App\Notifications;

use App\Enums\EstadoReserva;
use App\Models\Reserva;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Reserva confirmada, pendiente, rechazada, cancelada o no asistida (spec §1.6). */
class EstadoReservaNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly Reserva $reserva,
        public readonly EstadoReserva $estado,
        public readonly ?string $motivo = null,
    ) {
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
        $empresa = $reserva->empresa;
        $cuando = $reserva->inicio->setTimezone($empresa->zona_horaria)->format('d/m/Y H:i');

        return (new MailMessage)
            ->subject("Reserva {$reserva->codigo}: ".mb_strtolower($this->estado->etiqueta()))
            ->greeting('Hola')
            ->line("Su reserva {$reserva->codigo} en {$empresa->nombre} para {$reserva->personas} personas el {$cuando} está: **{$this->estado->etiqueta()}**.")
            ->lineIf($this->estado === EstadoReserva::Pendiente, 'Por el tamaño del grupo, la cafetería debe aprobarla; le avisaremos.')
            ->lineIf($this->motivo !== null && $this->estado !== EstadoReserva::Confirmada, "Motivo: {$this->motivo}")
            ->salutation($empresa->nombre);
    }
}
