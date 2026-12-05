<?php

namespace App\Services\Envios;

use App\Models\ZonaEnvio;

/**
 * Cálculo del recargo base por envío. Se enlaza en AppServiceProvider: cambiar a una
 * tarifa por distancia no toca PedidoService ni EnvioService.
 */
interface TarifaEnvio
{
    /** Importe con 2 decimales, sin aplicar promociones (envío gratis). */
    public function costo(ZonaEnvio $zona, string $subtotal): string;
}
