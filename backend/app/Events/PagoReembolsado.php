<?php

namespace App\Events;

use App\Models\Pago;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/** Reembolso completado (pasarela o Supervisor): se avisa al cliente tras el commit. */
class PagoReembolsado implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(public readonly Pago $pago) {}
}
