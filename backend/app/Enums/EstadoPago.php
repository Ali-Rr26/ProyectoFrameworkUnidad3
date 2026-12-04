<?php

namespace App\Enums;

/** Estados del pago, entidad separada del pedido (spec §1.3 «Pago»). */
enum EstadoPago: string
{
    case Pendiente = 'pendiente';
    case EnRevision = 'en_revision';
    case Aprobado = 'aprobado';
    case Rechazado = 'rechazado';
    case Reembolsado = 'reembolsado';

    /** @return list<self> */
    public function siguientes(): array
    {
        return match ($this) {
            self::Pendiente => [self::EnRevision, self::Aprobado, self::Rechazado],
            self::EnRevision => [self::Aprobado, self::Rechazado],
            self::Aprobado => [self::Reembolsado],
            self::Rechazado, self::Reembolsado => [],
        };
    }

    public function puedeTransicionarA(self $destino): bool
    {
        return in_array($destino, $this->siguientes(), true);
    }

    /** Un pago «vivo» bloquea crear otro para el mismo pedido (índice único parcial). */
    public function estaVigente(): bool
    {
        return $this !== self::Rechazado;
    }

    /** @return list<string> */
    public static function valores(): array
    {
        return array_map(fn (self $e): string => $e->value, self::cases());
    }
}
