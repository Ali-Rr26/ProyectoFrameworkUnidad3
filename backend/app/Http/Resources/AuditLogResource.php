<?php

namespace App\Http\Resources;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Registro de auditoría: quién, qué, cuándo, valor anterior y nuevo, IP (spec §4.9.5).
 * La entidad se expone por su tipo corto, sin ids internos.
 *
 * @mixin AuditLog
 */
class AuditLogResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'accion' => $this->accion,
            'entidad' => $this->entidad_type === null ? null : class_basename($this->entidad_type),
            'usuario' => $this->whenLoaded('user', fn (): ?array => $this->user === null ? null : [
                'nombre' => $this->user->nombre,
                'email' => $this->user->email,
            ]),
            'empresa' => $this->whenLoaded('empresa', fn (): ?array => $this->empresa === null ? null : [
                'nombre' => $this->empresa->nombre,
                'slug' => $this->empresa->slug,
            ]),
            'antes' => $this->valores_antes,
            'despues' => $this->valores_despues,
            'ip' => $this->ip,
            'fecha' => $this->created_at?->toIso8601String(),
        ];
    }
}
