<?php

namespace App\Events;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Acción que debe quedar en la auditoría (spec §4.9.5). Los servicios la disparan;
 * RegistrarAuditoria la persiste, así ningún servicio depende de la auditoría.
 */
class AccionAuditable
{
    use Dispatchable;

    /**
     * @param  array<string, mixed>|null  $antes
     * @param  array<string, mixed>|null  $despues
     */
    public function __construct(
        public readonly string $accion,
        public readonly ?User $actor,
        public readonly ?Model $entidad = null,
        public readonly ?array $antes = null,
        public readonly ?array $despues = null,
        public readonly ?int $empresaId = null,
    ) {}
}
