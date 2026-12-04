<?php

namespace App\Http\Resources;

use App\Models\HorarioAtencion;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin HorarioAtencion */
class HorarioAtencionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'dia_semana' => $this->dia_semana,
            'apertura' => substr((string) $this->apertura, 0, 5),
            'cierre' => substr((string) $this->cierre, 0, 5),
            'activo' => $this->activo,
        ];
    }
}
