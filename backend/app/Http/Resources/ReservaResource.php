<?php

namespace App\Http\Resources;

use App\Enums\EstadoReserva;
use App\Models\HistorialEstado;
use App\Models\Reserva;
use App\Models\ReservaMesa;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Reserva con sus mesas e historial. Los datos de contacto del cliente solo los ve el personal.
 *
 * @mixin Reserva
 */
class ReservaResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $esCliente = $request->user()?->id === $this->user_id;

        return [
            'uuid' => $this->uuid,
            'codigo' => $this->codigo,
            'estado' => $this->estado->value,
            'estado_etiqueta' => $this->estado->etiqueta(),
            'puede_cancelar' => $esCliente && in_array($this->estado, [EstadoReserva::Pendiente, EstadoReserva::Confirmada], true),
            'personas' => $this->personas,
            'inicio' => $this->inicio->toIso8601String(),
            'fin' => $this->fin->toIso8601String(),
            'notas' => $this->notas,
            'empresa' => $this->whenLoaded('empresa', fn (): array => ['nombre' => $this->empresa->nombre, 'slug' => $this->empresa->slug]),
            'cliente' => $this->when($this->relationLoaded('cliente') && ! $esCliente, fn (): array => [
                'nombre' => $this->cliente->nombre,
                'email' => $this->cliente->email,
                'telefono' => $this->cliente->telefono,
            ]),
            'mesas' => $this->whenLoaded('asignaciones', fn () => $this->asignaciones->map(fn (ReservaMesa $a): array => [
                'uuid' => $a->mesa->uuid,
                'numero' => $a->mesa->numero,
                'capacidad' => $a->mesa->capacidad,
                'activa' => $a->activa,
            ])),
            'historial' => $this->whenLoaded('historial', fn () => $this->historial->map(fn (HistorialEstado $h): array => [
                'de' => $h->de,
                'a' => $h->a,
                'motivo' => $h->motivo,
                'fecha' => $h->created_at?->toIso8601String(),
            ])),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
