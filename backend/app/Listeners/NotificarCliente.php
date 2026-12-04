<?php

namespace App\Listeners;

use App\Enums\EstadoPedido;
use App\Events\PagoRechazado;
use App\Events\PedidoCambioDeEstado;
use App\Notifications\EstadoPedidoNotification;
use App\Notifications\PagoRechazadoNotification;

/** Correos al cliente por eventos del pedido y del pago (spec §1.6). */
class NotificarCliente
{
    private const ESTADOS_NOTIFICADOS = [EstadoPedido::Confirmado, EstadoPedido::Listo, EstadoPedido::Cancelado, EstadoPedido::Anulado];

    public function handle(PedidoCambioDeEstado|PagoRechazado $event): void
    {
        if ($event instanceof PagoRechazado) {
            $pedido = $event->pago->pedido()->with('cliente')->firstOrFail();
            $pedido->cliente->notify(new PagoRechazadoNotification($pedido, $event->motivo));

            return;
        }

        if (in_array($event->a, self::ESTADOS_NOTIFICADOS, true)) {
            $event->pedido->loadMissing('cliente')->cliente
                ->notify(new EstadoPedidoNotification($event->pedido, $event->a, $event->motivo, $event->reembolsado));
        }
    }
}
