<?php

namespace App\Http\Resources;

use App\Enums\EstadoPago;
use App\Models\Pago;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Pago sin datos sensibles: solo los últimos 4 dígitos de la tarjeta (spec §1.5).
 *
 * @mixin Pago
 */
class PagoResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'metodo' => $this->metodo->value,
            'estado' => $this->estado->value,
            'estado_etiqueta' => $this->estado->etiqueta(),
            'monto' => $this->monto,
            'ultimos4' => $this->ultimos4,
            'referencia' => $this->referencia,
            'tiene_comprobante' => $this->comprobante_path !== null,
            'motivo_rechazo' => $this->when(
                $this->estado === EstadoPago::Rechazado && $this->relationLoaded('historial'),
                fn (): ?string => $this->historial->last()?->motivo,
            ),
            'pedido' => $this->whenLoaded('pedido', fn (): array => [
                'uuid' => $this->pedido->uuid,
                'codigo' => $this->pedido->codigo,
                'estado' => $this->pedido->estado->value,
            ]),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
