<?php

namespace App\Http\Requests\Pedidos;

use App\Enums\EstadoPedido;
use App\Models\Pago;
use App\Models\Pedido;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Motivo de cancelar o anular un pedido (personal), o de rechazar un pago. Obligatorio
 * cuando la spec lo exige (§1.3). Autoriza antes de validar: 403/404 antes que 422.
 */
class MotivoRequest extends FormRequest
{
    public function authorize(): Response
    {
        $pago = $this->route('pago');

        if ($pago instanceof Pago) {
            return Gate::inspect('verificar', $pago);
        }

        return Gate::inspect($this->esAnulacion() ? 'anular' : 'cancelar', $this->route('pedido'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['motivo' => [Rule::requiredIf(fn (): bool => $this->motivoObligatorio()), 'nullable', 'string', 'min:3', 'max:500']];
    }

    public function motivo(): ?string
    {
        $motivo = $this->validated('motivo');

        return is_string($motivo) ? $motivo : null;
    }

    private function esAnulacion(): bool
    {
        return $this->routeIs('*.anular');
    }

    private function motivoObligatorio(): bool
    {
        if ($this->route('pago') instanceof Pago) {
            return true; // rechazar un pago siempre lleva motivo
        }

        $pedido = $this->route('pedido');

        return $pedido instanceof Pedido
            && $pedido->estado->exigeMotivoPara($this->esAnulacion() ? EstadoPedido::Anulado : EstadoPedido::Cancelado);
    }
}
