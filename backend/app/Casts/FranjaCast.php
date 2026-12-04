<?php

namespace App\Casts;

use App\Support\Franja;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * Columna `tstzrange` ↔ Franja. Siempre semiabierta `[inicio, fin)` y en UTC.
 *
 * @implements CastsAttributes<Franja, Franja>
 */
class FranjaCast implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?Franja
    {
        if ($value === null) {
            return null;
        }

        if (! preg_match('/^[\[(]"?([^",]+)"?,"?([^")]+)"?[\])]$/', (string) $value, $m)) {
            throw new InvalidArgumentException("Rango no válido en {$key}.");
        }

        return new Franja(CarbonImmutable::parse($m[1])->utc(), CarbonImmutable::parse($m[2])->utc());
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }

        return sprintf('[%s,%s)', $value->inicio->utc()->toIso8601String(), $value->fin->utc()->toIso8601String());
    }
}
