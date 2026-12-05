<?php

namespace App\Services\Pagos\Pasarela;

use Illuminate\Support\Str;

/**
 * Pasarela de prueba (spec §1.5). Tarjetas documentadas en el README:
 * terminada en 0000 → rechazada por fondos insuficientes; terminada en 0002 →
 * rechazada por el banco; cualquier otra → aprobada.
 */
class PasarelaSimulada implements PasarelaPago
{
    public function cobrar(DatosTarjeta $tarjeta, string $monto, string $idempotencyKey): ResultadoPasarela
    {
        // Referencia derivada de la clave: un reintento con la misma clave da la misma referencia.
        $referencia = 'SIM-'.strtoupper(substr(hash('sha256', $idempotencyKey), 0, 12));

        return match ($tarjeta->ultimos4()) {
            '0000' => new ResultadoPasarela(false, $referencia, 'Fondos insuficientes.'),
            '0002' => new ResultadoPasarela(false, $referencia, 'Tarjeta rechazada por el banco emisor.'),
            default => new ResultadoPasarela(true, $referencia),
        };
    }

    public function reembolsar(string $referencia, string $monto): ResultadoPasarela
    {
        return new ResultadoPasarela(true, 'REM-'.strtoupper(Str::random(12)));
    }
}
