<?php

namespace App\Services\Pagos\Pasarela;

final readonly class ResultadoPasarela
{
    public function __construct(
        public bool $aprobado,
        public string $referencia,
        public ?string $motivo = null,
    ) {}
}
