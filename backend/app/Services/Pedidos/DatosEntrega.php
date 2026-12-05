<?php

namespace App\Services\Pedidos;

use App\Enums\TipoEntrega;
use App\Models\Direccion;
use App\Models\ZonaEnvio;
use InvalidArgumentException;

/** Modalidad de entrega elegida por el cliente (ya validada por el FormRequest). */
final readonly class DatosEntrega
{
    public function __construct(
        public TipoEntrega $tipo,
        public ?ZonaEnvio $zona = null,
        public ?Direccion $direccion = null,
    ) {
        if ($tipo === TipoEntrega::Domicilio && ($zona === null || $direccion === null)) {
            throw new InvalidArgumentException('La entrega a domicilio requiere zona y dirección.');
        }
    }

    public static function retiro(): self
    {
        return new self(TipoEntrega::Retiro);
    }

    /** @return array<string, mixed> Columnas del pedido; la dirección se copia. */
    public function atributos(): array
    {
        return [
            'tipo_entrega' => $this->tipo,
            'zona_envio_id' => $this->tipo === TipoEntrega::Domicilio ? $this->zona?->id : null,
            'direccion_entrega' => $this->tipo === TipoEntrega::Domicilio && $this->direccion !== null
                ? [...$this->direccion->copia(), 'zona' => $this->zona?->nombre]
                : null,
        ];
    }
}
