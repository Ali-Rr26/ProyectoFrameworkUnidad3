<?php

namespace App\Enums;

/**
 * Cómo recibe el cliente su pedido. Define qué transiciones admite cada modalidad: el
 * retiro termina en el local (`listo → entregado`); el domicilio sale con el repartidor
 * (`listo → en_camino → entregado`).
 */
enum TipoEntrega: string
{
    case Retiro = 'retiro';
    case Domicilio = 'domicilio';

    public function admite(EstadoPedido $de, EstadoPedido $a): bool
    {
        return match ($this) {
            self::Retiro => $a !== EstadoPedido::EnCamino,
            self::Domicilio => ! ($de === EstadoPedido::Listo && $a === EstadoPedido::Entregado),
        };
    }

    /** @return list<string> */
    public static function valores(): array
    {
        return array_map(fn (self $e): string => $e->value, self::cases());
    }
}
