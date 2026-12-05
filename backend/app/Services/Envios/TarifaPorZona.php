<?php

namespace App\Services\Envios;

use App\Models\ZonaEnvio;

/** Recargo fijo por zona, configurado por cada empresa. */
class TarifaPorZona implements TarifaEnvio
{
    public function costo(ZonaEnvio $zona, string $subtotal): string
    {
        return bcadd((string) $zona->costo, '0', 2);
    }
}
