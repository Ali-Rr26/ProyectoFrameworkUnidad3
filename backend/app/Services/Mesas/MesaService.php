<?php

namespace App\Services\Mesas;

use App\Events\AccionAuditable;
use App\Models\BloqueoMesa;
use App\Models\Mesa;
use App\Models\User;
use App\Support\Franja;

/** Bloqueos de mesas por franja (Supervisor). El CRUD de mesas no tiene reglas propias. */
class MesaService
{
    public function bloquear(Mesa $mesa, Franja $franja, string $motivo, User $actor): BloqueoMesa
    {
        $bloqueo = $mesa->bloqueos()->create([
            'periodo' => $franja,
            'motivo' => $motivo,
            'user_id' => $actor->id,
        ]);

        event(new AccionAuditable('mesa_bloqueada', $actor, $bloqueo, null, [
            'mesa' => $mesa->numero,
            'inicio' => $franja->inicio->toIso8601String(),
            'fin' => $franja->fin->toIso8601String(),
            'motivo' => $motivo,
        ], $mesa->empresa_id));

        return $bloqueo;
    }

    public function desbloquear(BloqueoMesa $bloqueo, User $actor): void
    {
        $bloqueo->delete();
        event(new AccionAuditable('mesa_desbloqueada', $actor, $bloqueo, ['motivo' => $bloqueo->motivo], null, $bloqueo->empresa_id));
    }
}
