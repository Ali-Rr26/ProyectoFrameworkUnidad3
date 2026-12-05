<?php

namespace App\Models\Concerns;

use App\Models\HistorialEstado;
use App\Models\User;
use BackedEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Modelos con estados (pedidos, pagos y, en la Fase 5, reservas): registran cada cambio
 * en `historial_estados`.
 *
 * @mixin Model
 */
trait TieneHistorial
{
    /** @return MorphMany<HistorialEstado, $this> */
    public function historial(): MorphMany
    {
        return $this->morphMany(HistorialEstado::class, 'estadoable')->orderBy('created_at')->orderBy('id');
    }

    public function registrarEstado(?BackedEnum $de, BackedEnum $a, ?User $actor = null, ?string $motivo = null): HistorialEstado
    {
        return $this->historial()->create([
            'empresa_id' => $this->getAttribute('empresa_id'),
            'de' => $de?->value,
            'a' => $a->value,
            'user_id' => $actor?->id,
            'motivo' => $motivo,
        ]);
    }
}
