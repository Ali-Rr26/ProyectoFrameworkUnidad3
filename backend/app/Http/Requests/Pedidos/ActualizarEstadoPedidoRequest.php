<?php

namespace App\Http\Requests\Pedidos;

use App\Enums\EstadoPedido;
use App\Models\Pedido;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * PUT /pedidos/{pedido}/estado: el destino va en el cuerpo. Usa las mismas reglas que las
 * rutas por acción: permiso según el destino y motivo cuando la spec lo exige (§1.3).
 */
class ActualizarEstadoPedidoRequest extends FormRequest
{
    /** Destinos que el personal puede pedir; `pendiente` solo existe al crear. */
    private const DESTINOS = [
        EstadoPedido::Confirmado, EstadoPedido::EnPreparacion, EstadoPedido::Listo, EstadoPedido::EnCamino,
        EstadoPedido::Entregado, EstadoPedido::Cancelado, EstadoPedido::Anulado,
    ];

    public function authorize(): Response
    {
        return Gate::inspect(match ($this->destinoSolicitado()) {
            EstadoPedido::Cancelado => 'cancelar',
            EstadoPedido::Anulado => 'anular',
            EstadoPedido::EnCamino, EstadoPedido::Entregado => 'entregar',
            default => 'procesar',
        }, $this->route('pedido'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'estado' => ['required', 'string', Rule::enum(EstadoPedido::class)->only(self::DESTINOS)],
            'motivo' => [Rule::requiredIf(fn (): bool => $this->motivoObligatorio()), 'nullable', 'string', 'min:3', 'max:500'],
        ];
    }

    public function destino(): EstadoPedido
    {
        return EstadoPedido::from((string) $this->validated('estado'));
    }

    public function motivo(): ?string
    {
        $motivo = $this->validated('motivo');

        return is_string($motivo) ? $motivo : null;
    }

    private function destinoSolicitado(): ?EstadoPedido
    {
        return EstadoPedido::tryFrom($this->string('estado')->value());
    }

    private function motivoObligatorio(): bool
    {
        $pedido = $this->route('pedido');
        $destino = $this->destinoSolicitado();

        return $pedido instanceof Pedido && $destino !== null && $pedido->estado->exigeMotivoPara($destino);
    }
}
