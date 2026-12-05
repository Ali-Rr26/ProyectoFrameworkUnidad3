<?php

namespace App\Enums;

/** Métodos de pago (spec §1.5). Agregar uno es extender este enum. */
enum MetodoPago: string
{
    case Tarjeta = 'tarjeta';
    case Transferencia = 'transferencia';
    case Efectivo = 'efectivo';

    /** @return list<string> */
    public static function valores(): array
    {
        return array_map(fn (self $e): string => $e->value, self::cases());
    }
}
