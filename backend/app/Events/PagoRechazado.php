<?php

namespace App\Events;

use App\Models\Pago;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

class PagoRechazado implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(public readonly Pago $pago, public readonly ?string $motivo = null) {}
}
