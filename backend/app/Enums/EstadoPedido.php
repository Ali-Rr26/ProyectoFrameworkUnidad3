<?php

namespace App\Enums;

/**
 * Estados del pedido y sus transiciones permitidas (spec §1.3). Única definición:
 * la usan el servicio, la política y el CHECK de la base.
 */
enum EstadoPedido: string
{
    case Pendiente = 'pendiente';
    case Confirmado = 'confirmado';
    case EnPreparacion = 'en_preparacion';
    case Listo = 'listo';
    case Entregado = 'entregado';
    case Cancelado = 'cancelado';
    case Anulado = 'anulado';

    /** @return list<self> */
    public function siguientes(): array
    {
        return match ($this) {
            self::Pendiente => [self::Confirmado, self::Cancelado],
            self::Confirmado => [self::EnPreparacion, self::Cancelado],
            self::EnPreparacion => [self::Listo, self::Cancelado],
            self::Listo => [self::Entregado],
            self::Entregado => [self::Anulado],
            self::Cancelado, self::Anulado => [],
        };
    }

    public function puedeTransicionarA(self $destino): bool
    {
        return in_array($destino, $this->siguientes(), true);
    }

    /** Pasar a `$destino` desde este estado exige motivo (spec §1.3). */
    public function exigeMotivoPara(self $destino): bool
    {
        return $destino === self::Anulado
            || ($destino === self::Cancelado && $this !== self::Pendiente);
    }

    public function etiqueta(): string
    {
        return match ($this) {
            self::Pendiente => 'pendiente',
            self::Confirmado => 'confirmado',
            self::EnPreparacion => 'en preparación',
            self::Listo => 'listo',
            self::Entregado => 'entregado',
            self::Cancelado => 'cancelado',
            self::Anulado => 'anulado',
        };
    }

    /** @return list<string> */
    public static function valores(): array
    {
        return array_map(fn (self $e): string => $e->value, self::cases());
    }
}
