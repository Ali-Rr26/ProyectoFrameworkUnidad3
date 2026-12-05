<?php

namespace App\Enums;

/** Estados de la reserva y sus transiciones (spec §1.3 «Reserva»). */
enum EstadoReserva: string
{
    case Pendiente = 'pendiente';
    case Confirmada = 'confirmada';
    case EnCurso = 'en_curso';
    case Completada = 'completada';
    case NoAsistio = 'no_asistio';
    case Rechazada = 'rechazada';
    case Cancelada = 'cancelada';

    /** @return list<self> */
    public function siguientes(): array
    {
        return match ($this) {
            self::Pendiente => [self::Confirmada, self::Rechazada, self::Cancelada],
            self::Confirmada => [self::EnCurso, self::NoAsistio, self::Cancelada],
            self::EnCurso => [self::Completada],
            self::Completada, self::NoAsistio, self::Rechazada, self::Cancelada => [],
        };
    }

    public function puedeTransicionarA(self $destino): bool
    {
        return in_array($destino, $this->siguientes(), true);
    }

    /** Estados que ocupan mesa: al salir de ellos la mesa se libera. */
    public function ocupaMesa(): bool
    {
        return in_array($this, [self::Confirmada, self::EnCurso], true);
    }

    public function etiqueta(): string
    {
        return match ($this) {
            self::Pendiente => 'Pendiente de aprobación',
            self::Confirmada => 'Confirmada',
            self::EnCurso => 'En curso',
            self::Completada => 'Completada',
            self::NoAsistio => 'No asistió',
            self::Rechazada => 'Rechazada',
            self::Cancelada => 'Cancelada',
        };
    }

    /** @return list<string> */
    public static function valores(): array
    {
        return array_map(fn (self $e): string => $e->value, self::cases());
    }
}
