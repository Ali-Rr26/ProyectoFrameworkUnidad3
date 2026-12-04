<?php

namespace App\Models;

use App\Casts\FranjaCast;
use App\Models\Concerns\BelongsToEmpresa;
use App\Models\Concerns\TieneUuid;
use App\Support\Franja;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property Franja $periodo
 */
#[Fillable(['mesa_id', 'periodo', 'motivo', 'user_id'])]
class BloqueoMesa extends Model
{
    use BelongsToEmpresa, TieneUuid;

    protected $table = 'bloqueos_mesa';

    protected function casts(): array
    {
        return ['periodo' => FranjaCast::class];
    }

    /** @return BelongsTo<Mesa, $this> */
    public function mesa(): BelongsTo
    {
        return $this->belongsTo(Mesa::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
