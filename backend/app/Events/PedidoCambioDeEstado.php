<?php

namespace App\Events;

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
        public readonly bool $reembolsado = false,
    ) {}
}
