<?php

namespace App\Http\Resources;

use App\Models\ZonaEnvio;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ZonaEnvio */
class ZonaEnvioResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'nombre' => $this->nombre,
            'costo' => $this->costo,
            'activa' => $this->activa,
        ];
    }
}
