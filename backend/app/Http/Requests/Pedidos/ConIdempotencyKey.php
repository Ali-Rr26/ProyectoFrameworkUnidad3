<?php

namespace App\Http\Requests\Pedidos;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Cabecera `Idempotency-Key` (UUID generado por el cliente) para operaciones sensibles
 * a duplicados: crear pedido y pagar (reglas/09).
 *
 * @mixin FormRequest
 */
trait ConIdempotencyKey
{
    protected function incorporarIdempotencyKey(): void
    {
        $this->merge(['idempotency_key' => $this->header('Idempotency-Key')]);
    }

    /** @return array<string, list<string>> */
    protected function reglaIdempotencyKey(): array
    {
        return ['idempotency_key' => ['required', 'uuid']];
    }

    public function idempotencyKey(): string
    {
        return (string) $this->validated('idempotency_key');
    }
}
