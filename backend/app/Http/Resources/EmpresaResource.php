<?php

namespace App\Http\Resources;

use App\Models\Empresa;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Empresa */
class EmpresaResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'nombre' => $this->nombre,
            'slug' => $this->slug,
            'ruc' => $this->ruc,
            'email' => $this->email,
            'telefono' => $this->telefono,
            'direccion' => $this->direccion,
            'zona_horaria' => $this->zona_horaria,
            'activa' => $this->activa,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
