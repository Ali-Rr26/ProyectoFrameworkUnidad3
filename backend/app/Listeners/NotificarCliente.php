<?php

namespace App\Listeners;

use App\Enums\EstadoPedido;
use App\Events\PagoRechazado;
use App\Events\PagoReembolsado;
use App\Events\PedidoCambioDeEstado;
use App\Notifications\EstadoPedidoNotification;
use App\Notifications\PagoRechazadoNotification;
use App\Notifications\PagoReembolsadoNotification;

/** Correos al cliente por eventos del pedido y del pago (spec §1.6). */
class NotificarCliente
{
    private const ESTADOS_NOTIFICADOS = [EstadoPedido::Confirmado, EstadoPedido::Listo, EstadoPedido::Cancelado, EstadoPedido::Anulado];

    public function handle(PedidoCambioDeEstado|PagoRechazado|PagoReembolsado $event): void
    {
        if ($event instanceof PedidoCambioDeEstado) {
            if (in_array($event->a, self::ESTADOS_NOTIFICADOS, true)) {
                $event->pedido->loadMissing('cliente')->cliente
                    ->notify(new EstadoPedidoNotification($event->pedido, $event->a, $event->motivo, $event->pago));
            }

            return;
        }

        $pedido = $event->pago->pedido()->with('cliente')->firstOrFail();

        $pedido->cliente->notify($event instanceof PagoRechazado
            ? new PagoRechazadoNotification($pedido, $event->motivo)
            : new PagoReembolsadoNotification($event->pago));
    }
}
