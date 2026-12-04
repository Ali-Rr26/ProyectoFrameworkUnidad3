<?php

namespace App\Exceptions;

use App\Enums\CodigoError;
use Carbon\CarbonImmutable;

/** Operación fuera del horario de atención (spec §1.4): 403 con el próximo horario. */
class FueraDeHorarioException extends DominioException
{
    public static function paraPedidos(?CarbonImmutable $proximaApertura): self
    {
        return new self($proximaApertura === null
            ? 'La cafetería no recibe pedidos en este momento.'
            : 'La cafetería no recibe pedidos en este momento. Abre '.self::cuando($proximaApertura).'.');
    }

    public static function franjaNoValida(): self
    {
        return new self('La franja solicitada está fuera del horario de atención.');
    }

    private static function cuando(CarbonImmutable $fecha): string
    {
        return $fecha->isToday() ? 'hoy a las '.$fecha->format('H:i') : 'el '.$fecha->format('d/m/Y').' a las '.$fecha->format('H:i');
    }

    public function status(): int
    {
        return 403;
    }

    public function codigo(): CodigoError
    {
        return CodigoError::FueraDeHorario;
    }
}
