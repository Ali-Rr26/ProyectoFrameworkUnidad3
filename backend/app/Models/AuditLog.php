<?php

namespace App\Models;

use App\Models\Concerns\BelongsToEmpresa;
use App\Models\Concerns\TieneUuid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable(['empresa_id', 'user_id', 'accion', 'entidad_type', 'entidad_id', 'valores_antes', 'valores_despues', 'ip'])]
class AuditLog extends Model
{
    use BelongsToEmpresa, TieneUuid;

    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'valores_antes' => 'array',
            'valores_despues' => 'array',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return MorphTo<Model, $this> */
    public function entidad(): MorphTo
    {
        return $this->morphTo();
    }
}
