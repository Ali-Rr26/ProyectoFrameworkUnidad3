<?php

namespace App\Http\Resources;

use App\Models\BloqueoMesa;
use App\Support\EmpresaActual;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin BloqueoMesa */
class BloqueoMesaResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $zona = app(EmpresaActual::class)->get()->zona_horaria ?? 'UTC';

        return [
            'uuid' => $this->uuid,
            'mesa' => $this->whenLoaded('mesa', fn (): array => ['uuid' => $this->mesa->uuid, 'numero' => $this->mesa->numero]),
            'inicio' => $this->periodo->inicio->setTimezone($zona)->toIso8601String(),
            'fin' => $this->periodo->fin->setTimezone($zona)->toIso8601String(),
            'motivo' => $this->motivo,
        ];
    }
}
