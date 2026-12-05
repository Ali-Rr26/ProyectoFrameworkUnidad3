<?php

namespace App\Listeners;

use App\Enums\EstadoPedido;
use App\Events\PedidoCambioDeEstado;
use App\Jobs\GenerarComprobantePedido;

/**
 * Al confirmarse el pedido se genera su comprobante; al entregarse se regenera para
 * reflejar el pago (efectivo se registra al entregar).
 */
class GenerarComprobante
{
    public function handle(PedidoCambioDeEstado $event): void
    {
        if (in_array($event->a, [EstadoPedido::Confirmado, EstadoPedido::Entregado], true)) {
            GenerarComprobantePedido::dispatch($event->pedido);
        }
    }
}
