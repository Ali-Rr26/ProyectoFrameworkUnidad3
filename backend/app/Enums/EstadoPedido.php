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
    case EnCamino = 'en_camino';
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
            // Retiro o domicilio: TipoEntrega::admite() decide cuál de las dos aplica.
            self::Listo => [self::Entregado, self::EnCamino],
            self::EnCamino => [self::Entregado, self::Cancelado],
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

    /**
     * Como en las apps de retiro en local: el cliente cancela mientras la cafetería no
     * empiece a prepararlo. Después, solo el Supervisor (con motivo).
     */
    public function cancelablePorCliente(): bool
    {
        return in_array($this, [self::Pendiente, self::Confirmado], true);
    }

    /** Texto para el cliente (línea de tiempo, correos). */
    public function etiqueta(): string
    {
        return match ($this) {
            self::Pendiente => 'Pendiente',
            self::Confirmado => 'Confirmado',
            self::EnPreparacion => 'En preparación',
            self::Listo => 'Listo para retirar',
            self::EnCamino => 'En camino',
            self::Entregado => 'Entregado',
            self::Cancelado => 'Cancelado',
            self::Anulado => 'Anulado',
        };
    }

    /** @return list<string> */
    public static function valores(): array
    {
        return array_map(fn (self $e): string => $e->value, self::cases());
    }
}
