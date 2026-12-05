<?php

namespace App\Services\Pagos\Pasarela;

/**
 * Datos de tarjeta en memoria durante el cobro. Nunca se guardan ni se registran:
 * solo salen los últimos 4 dígitos (spec §1.5).
 */
final readonly class DatosTarjeta
{
    public function __construct(
        #[\SensitiveParameter] public string $numero,
        #[\SensitiveParameter] public string $cvv,
        #[\SensitiveParameter] public string $vencimiento,
        public string $titular,
    ) {}

    public function ultimos4(): string
    {
        return substr($this->numero, -4);
    }

    /** @return array<string, string> */
    public function __debugInfo(): array
    {
        return ['ultimos4' => $this->ultimos4()];
    }
}
