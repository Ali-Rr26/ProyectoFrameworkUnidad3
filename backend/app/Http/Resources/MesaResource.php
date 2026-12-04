<?php

namespace App\Http\Resources;

use App\Models\Mesa;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Mesa */
class MesaResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'numero' => $this->numero,
            'capacidad' => $this->capacidad,
            'zona' => $this->zona,
            'activa' => $this->activa,
        ];
    }
}
