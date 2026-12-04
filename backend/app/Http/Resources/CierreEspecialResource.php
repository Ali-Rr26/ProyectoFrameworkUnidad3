<?php

namespace App\Http\Resources;

use App\Models\CierreEspecial;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin CierreEspecial */
class CierreEspecialResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'fecha' => $this->fecha->toDateString(),
            'motivo' => $this->motivo,
        ];
    }
}
