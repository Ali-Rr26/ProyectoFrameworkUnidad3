<?php

namespace App\Http\Resources;

use App\Models\HistorialEstado;
use App\Models\Pedido;
use App\Models\PedidoItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Pedido con líneas, pago e historial. El subtotal se calcula (no se guarda: 3FN).
 * Los datos de contacto del cliente solo se exponen al personal.
 *
 * @mixin Pedido
 */
class PedidoResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'codigo' => $this->codigo,
            'estado' => $this->estado->value,
            'estado_etiqueta' => $this->etiquetaEstado(),
            // Para el botón «Cancelar» del cliente (antes de que empiece la preparación).
            'puede_cancelar' => $request->user()?->id === $this->user_id && $this->estado->cancelablePorCliente(),
            'tipo_entrega' => $this->tipo_entrega->value,
            'subtotal' => $this->subtotal,
            'costo_envio' => $this->costo_envio,
            'total' => $this->total,
            'direccion_entrega' => $this->direccion_entrega,
            'repartidor' => $this->whenLoaded('repartidor', fn (): ?array => $this->repartidor === null ? null : [
                'uuid' => $this->repartidor->uuid,
                'nombre' => $this->repartidor->nombre,
                'telefono' => $this->repartidor->telefono,
            ]),
            'notas' => $this->notas,
            'empresa' => $this->whenLoaded('empresa', fn (): array => [
                'nombre' => $this->empresa->nombre,
                'slug' => $this->empresa->slug,
            ]),
            'cliente' => $this->when(
                $this->relationLoaded('cliente') && $request->user()?->id !== $this->user_id,
                fn (): array => [
                    'nombre' => $this->cliente->nombre,
                    'email' => $this->cliente->email,
                    'telefono' => $this->cliente->telefono,
                ],
            ),
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn (PedidoItem $item): array => [
                'producto' => [
                    'uuid' => $item->producto->uuid,
                    'nombre' => $item->producto->nombre,
                ],
                'cantidad' => $item->cantidad,
                'precio_unitario' => $item->precio_unitario,
                'subtotal' => $item->subtotal(),
            ])),
            'pago' => $this->whenLoaded('ultimoPago', fn (): ?PagoResource => $this->ultimoPago === null ? null : new PagoResource($this->ultimoPago)),
            'historial' => $this->whenLoaded('historial', fn () => $this->historial->map(fn (HistorialEstado $h): array => [
                'de' => $h->de,
                'a' => $h->a,
                'motivo' => $h->motivo,
                'fecha' => $h->created_at?->toIso8601String(),
            ])),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
