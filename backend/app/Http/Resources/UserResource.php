<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin User */
class UserResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'nombre' => $this->nombre,
            'email' => $this->email,
            'telefono' => $this->telefono,
            'activo' => $this->is_active,
            'rol' => $this->whenLoaded('role', fn (): array => [
                'slug' => $this->role->slug,
                'nombre' => $this->role->nombre,
            ]),
            'empresa' => $this->whenLoaded('empresa', fn (): ?array => $this->empresa === null ? null : [
                'uuid' => $this->empresa->uuid,
                'nombre' => $this->empresa->nombre,
                'slug' => $this->empresa->slug,
            ]),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
