<?php

namespace App\Notifications;

use App\Enums\EstadoPago;
use App\Enums\EstadoPedido;
use App\Enums\TipoEntrega;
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
        public readonly ?EstadoPago $pago = null,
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
            )->line($pedido->tipo_entrega === TipoEntrega::Domicilio
                ? 'Le avisaremos cuando salga hacia su dirección.'
                : 'Le avisaremos cuando esté listo para retirar.'),
            EstadoPedido::EnCamino => $mensaje->subject("Pedido {$codigo} en camino")
                ->line("Su pedido {$codigo} va en camino a: ".($pedido->direccion_entrega['calle'] ?? 'su dirección').'.'),
            EstadoPedido::Listo => $mensaje->subject("Pedido {$codigo} listo para retirar")
                ->line("Su pedido {$codigo} está listo. Puede retirarlo en {$pedido->empresa->nombre}."),
            default => $mensaje->subject("Pedido {$codigo} ".mb_strtolower($this->estado->etiqueta()))
                ->line("Su pedido {$codigo} fue ".mb_strtolower($this->estado->etiqueta()).'.')
                ->lineIf($this->motivo !== null, "Motivo: {$this->motivo}")
                ->lineIf($this->pago === EstadoPago::PorReembolsar,
                    "El reembolso de \${$pedido->total} está en proceso; le avisaremos cuando se complete.")
                ->lineIf($this->pago === EstadoPago::EnRevision,
                    'Verificaremos su comprobante de transferencia; si el pago se confirma, le reembolsaremos el importe.'),
        };
    }

    private function resumen(MailMessage $mensaje, Pedido $pedido): MailMessage
    {
        foreach ($pedido->items as $item) {
            $mensaje->line("{$item->cantidad} × {$item->producto->nombre}: \${$item->subtotal()}");
        }

        if ($pedido->tipo_entrega === TipoEntrega::Domicilio) {
            $mensaje->line("Envío: \${$pedido->costo_envio}");
        }

        return $mensaje->line("**Total: \${$pedido->total}**");
    }
}
