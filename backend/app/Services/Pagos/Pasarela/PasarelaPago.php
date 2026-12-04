<?php

namespace App\Services\Pagos\Pasarela;

/**
 * Contrato de la pasarela de pagos (spec §1.5). Cambiar a una pasarela real es otra
 * implementación de esta interfaz, registrada en AppServiceProvider.
 */
interface PasarelaPago
{
    /** Cobra `$monto` (decimal en texto). La misma `$idempotencyKey` nunca cobra dos veces. */
    public function cobrar(DatosTarjeta $tarjeta, string $monto, string $idempotencyKey): ResultadoPasarela;

    public function reembolsar(string $referencia, string $monto): ResultadoPasarela;
}
