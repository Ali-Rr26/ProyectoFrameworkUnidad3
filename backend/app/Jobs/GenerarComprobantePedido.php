<?php

namespace App\Jobs;

use App\Models\Pedido;
use App\Services\Pedidos\ComprobantePedidoService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Genera el PDF fuera de la petición; uno a la vez por pedido, con reintentos. */
class GenerarComprobantePedido implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [10, 60];

    public function __construct(public readonly Pedido $pedido)
    {
        $this->afterCommit();
    }

    public function uniqueId(): string
    {
        return $this->pedido->uuid;
    }

    public function handle(ComprobantePedidoService $comprobantes): void
    {
        $comprobantes->generar($this->pedido->fresh() ?? $this->pedido);
    }
}
