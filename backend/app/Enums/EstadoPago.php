<?php

namespace App\Enums;

/**
 * Estados del pago, entidad separada del pedido (spec §1.3 «Pago»). Al cancelar o anular
 * un pedido cobrado, el pago pasa a `por_reembolsar` y solo llega a `reembolsado` cuando
 * la pasarela devuelve la tarjeta o un Supervisor confirma la devolución.
 */
enum EstadoPago: string
{
    case Pendiente = 'pendiente';
    case EnRevision = 'en_revision';
    case Aprobado = 'aprobado';
    case Rechazado = 'rechazado';
    case PorReembolsar = 'por_reembolsar';
    case Reembolsado = 'reembolsado';

    /** @return list<self> */
    public function siguientes(): array
    {
        return match ($this) {
            self::Pendiente => [self::EnRevision, self::Aprobado, self::Rechazado],
            // En revisión de un pedido ya cancelado: verificada, pasa directo a reembolsar.
            self::EnRevision => [self::Aprobado, self::Rechazado, self::PorReembolsar],
            self::Aprobado => [self::PorReembolsar],
            self::PorReembolsar => [self::Reembolsado],
            self::Rechazado, self::Reembolsado => [],
        };
    }

    public function puedeTransicionarA(self $destino): bool
    {
        return in_array($destino, $this->siguientes(), true);
    }

    public function etiqueta(): string
    {
        return match ($this) {
            self::Pendiente => 'Pendiente',
            self::EnRevision => 'En revisión',
            self::Aprobado => 'Aprobado',
            self::Rechazado => 'Rechazado',
            self::PorReembolsar => 'Reembolso en proceso',
            self::Reembolsado => 'Reembolsado',
        };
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
