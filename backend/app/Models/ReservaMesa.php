<?php

namespace App\Models;

use App\Casts\FranjaCast;
use App\Support\Franja;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Mesa ocupada por una reserva en una franja. La restricción EXCLUDE de la tabla impide
 * dos asignaciones activas solapadas de la misma mesa.
 *
 * @property Franja $periodo
 * @property bool $activa
 */
#[Fillable(['empresa_id', 'reserva_id', 'mesa_id', 'periodo', 'activa'])]
class ReservaMesa extends Model
{
    protected $table = 'reserva_mesa';

    protected function casts(): array
    {
        return ['periodo' => FranjaCast::class, 'activa' => 'boolean'];
    }

    /** @return BelongsTo<Mesa, $this> */
    public function mesa(): BelongsTo
    {
        return $this->belongsTo(Mesa::class);
    }
}
