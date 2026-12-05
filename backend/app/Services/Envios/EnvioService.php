<?php

namespace App\Services\Envios;

use App\Enums\TipoEntrega;
use App\Exceptions\OperacionNoPermitidaException;
use App\Models\Empresa;
use App\Services\Empresas\ConfiguracionService;
use App\Services\Pedidos\DatosEntrega;

/**
 * Reglas de entrega a domicilio de cada empresa: si la ofrece, zona activa, pedido mínimo
 * y envío gratis. El importe base lo da la tarifa enlazada en el contenedor.
 */
class EnvioService
{
    public function __construct(
        private readonly TarifaEnvio $tarifa,
        private readonly ConfiguracionService $configuracion,
    ) {}

    /** Recargo por envío para un subtotal; 0.00 en retiro o con envío gratis. */
    public function costo(Empresa $empresa, DatosEntrega $entrega, string $subtotal): string
    {
        if ($entrega->tipo === TipoEntrega::Retiro || $entrega->zona === null) {
            return '0.00';
        }

        $config = $this->configuracion->de($empresa);

        if (! $config->entrega_domicilio) {
            throw new OperacionNoPermitidaException('Esta cafetería no ofrece entrega a domicilio.');
        }

        if (! $entrega->zona->activa) {
            throw new OperacionNoPermitidaException('La zona de entrega elegida ya no está disponible.');
        }

        if (bccomp($subtotal, (string) $config->pedido_minimo_domicilio, 2) < 0) {
            throw new OperacionNoPermitidaException("El pedido mínimo para entrega a domicilio es \${$config->pedido_minimo_domicilio}.");
        }

        if ($config->envio_gratis_desde !== null && bccomp($subtotal, (string) $config->envio_gratis_desde, 2) >= 0) {
            return '0.00';
        }

        return $this->tarifa->costo($entrega->zona, $subtotal);
    }
}
