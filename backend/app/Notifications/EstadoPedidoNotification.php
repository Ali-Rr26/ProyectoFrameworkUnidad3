<?php

namespace App\Notifications;

use App\Enums\EstadoPedido;
use App\Models\Pedido;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Pedido confirmado, listo, cancelado o anulado (spec §1.6). En cola, tras el commit. */
class EstadoPedidoNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly Pedido $pedido,
        public readonly EstadoPedido $estado,
        public readonly ?string $motivo = null,
        public readonly bool $reembolsado = false,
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
        $pedido = $this->pedido->loadMissing(['items.producto', 'empresa']);
        $codigo = $pedido->codigo;
        $mensaje = (new MailMessage)->greeting('Hola')->salutation($pedido->empresa->nombre);

        return match ($this->estado) {
            EstadoPedido::Confirmado => $this->resumen(
                $mensaje->subject("Pedido {$codigo} confirmado")->line("Su pedido {$codigo} fue confirmado."),
                $pedido,
            )->line('Le avisaremos cuando esté listo para retirar.'),
            EstadoPedido::Listo => $mensaje->subject("Pedido {$codigo} listo para retirar")
                ->line("Su pedido {$codigo} está listo. Puede retirarlo en {$pedido->empresa->nombre}."),
            default => $mensaje->subject("Pedido {$codigo} {$this->estado->etiqueta()}")
                ->line("Su pedido {$codigo} fue {$this->estado->etiqueta()}.")
                ->lineIf($this->motivo !== null, "Motivo: {$this->motivo}")
                ->lineIf($this->reembolsado, "Se registró el reembolso de \${$pedido->total}."),
        };
    }

    private function resumen(MailMessage $mensaje, Pedido $pedido): MailMessage
    {
        foreach ($pedido->items as $item) {
            $mensaje->line("{$item->cantidad} × {$item->producto->nombre}: \${$item->subtotal()}");
        }

        return $mensaje->line("**Total: \${$pedido->total}**");
    }
}
