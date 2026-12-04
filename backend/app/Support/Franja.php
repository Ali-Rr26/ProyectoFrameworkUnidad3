<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use InvalidArgumentException;

/** Intervalo semiabierto [inicio, fin) en el tiempo; espejo de `tstzrange` de PostgreSQL. */
final readonly class Franja
{
    public function __construct(public CarbonImmutable $inicio, public CarbonImmutable $fin)
    {
        if (! $fin->greaterThan($inicio)) {
            throw new InvalidArgumentException('El fin de la franja debe ser posterior al inicio.');
        }
    }

    public function minutos(): int
    {
        return (int) $this->inicio->diffInMinutes($this->fin);
    }
}
