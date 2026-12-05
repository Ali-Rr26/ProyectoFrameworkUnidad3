<?php

namespace App\Events;

use App\Enums\EstadoPago;
use App\Enums\EstadoPedido;
use App\Models\Pedido;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/** Se despacha tras confirmar la transacción: los correos nunca salen de un rollback. */
class PedidoCambioDeEstado implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public readonly Pedido $pedido,
        public readonly ?EstadoPedido $de,
        public readonly EstadoPedido $a,
        public readonly ?string $motivo = null,
        /** Situación del dinero al cancelar/anular: en revisión o por reembolsar. */
        public readonly ?EstadoPago $pago = null,
    ) {}
}
