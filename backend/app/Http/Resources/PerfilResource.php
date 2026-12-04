<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

/** Usuario autenticado con sus permisos (GET /api/auth/me, spec §4.9.6). */
class PerfilResource extends UserResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [...parent::toArray($request), 'permisos' => $this->permisos()];
    }
}
