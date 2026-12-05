<?php

namespace App\Notifications;

use App\Models\Pago;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Reembolso completado del pedido cancelado o anulado (spec §1.6). */
class PagoReembolsadoNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly Pago $pago)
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
        $pedido = $this->pago->pedido()->with('empresa')->firstOrFail();

        return (new MailMessage)
            ->subject("Reembolso del pedido {$pedido->codigo}")
            ->greeting('Hola')
            ->line("Le devolvimos \${$this->pago->monto} del pedido {$pedido->codigo}.")
            ->lineIf($this->pago->ultimos4 !== null, "El importe se acreditará en la tarjeta terminada en {$this->pago->ultimos4}.")
            ->salutation($pedido->empresa->nombre);
    }
}
