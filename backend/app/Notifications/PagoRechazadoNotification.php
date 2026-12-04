<?php

namespace App\Notifications;

use App\Models\Pedido;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Pago rechazado o comprobante no válido (spec §1.6). Sin datos de tarjeta. */
class PagoRechazadoNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly Pedido $pedido, public readonly ?string $motivo = null)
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
        $pedido = $this->pedido->loadMissing('empresa');

        return (new MailMessage)
            ->subject("Pago del pedido {$pedido->codigo} no aprobado")
            ->greeting('Hola')
            ->line("El pago de su pedido {$pedido->codigo} no fue aprobado.")
            ->lineIf($this->motivo !== null, "Motivo: {$this->motivo}")
            ->line('Puede intentarlo nuevamente con otro medio de pago mientras el pedido siga pendiente.')
            ->salutation($pedido->empresa->nombre);
    }
}
