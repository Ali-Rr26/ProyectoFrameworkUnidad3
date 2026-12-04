<?php

namespace App\Models;

use App\Models\Concerns\BelongsToEmpresa;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** Cambio de estado de un pedido, pago o reserva (línea de tiempo, spec §1.3). */
#[Fillable(['empresa_id', 'de', 'a', 'user_id', 'motivo'])]
class HistorialEstado extends Model
{
    use BelongsToEmpresa;

    public const UPDATED_AT = null;

    protected $table = 'historial_estados';

    /** @return MorphTo<Model, $this> */
    public function estadoable(): MorphTo
    {
        return $this->morphTo();
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
