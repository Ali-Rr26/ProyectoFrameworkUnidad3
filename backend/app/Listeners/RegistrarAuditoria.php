<?php

namespace App\Listeners;

use App\Events\AccionAuditable;
use App\Models\AuditLog;
use Illuminate\Auth\Events\Failed;
use Illuminate\Database\Eloquent\Model;

/**
 * Persiste la auditoría. Síncrono a propósito: el registro debe existir aunque la
 * cola esté detenida y conservar la IP de la petición.
 */
class RegistrarAuditoria
{
    public function handle(AccionAuditable|Failed $event): void
    {
        if ($event instanceof Failed) {
            $this->registrar('login_fallido', null, null, null, [
                'email' => $event->credentials['email'] ?? null,
            ], $event->user?->getAttribute('empresa_id'));

            return;
        }

        $this->registrar(
            $event->accion,
            $event->actor?->id,
            $event->entidad,
            $event->antes,
            $event->despues,
            $event->empresaId,
        );
    }

    /**
     * @param  array<string, mixed>|null  $antes
     * @param  array<string, mixed>|null  $despues
     */
    private function registrar(string $accion, ?int $userId, ?Model $entidad, ?array $antes, ?array $despues, mixed $empresaId): void
    {
        AuditLog::query()->create([
            'empresa_id' => $empresaId,
            'user_id' => $userId,
            'accion' => $accion,
            'entidad_type' => $entidad?->getMorphClass(),
            'entidad_id' => $entidad?->getKey(),
            'valores_antes' => $antes,
            'valores_despues' => $despues,
            'ip' => request()->ip(),
        ]);
    }
}
