<?php

namespace App\Http\Requests\Pedidos;

use App\Enums\MetodoPago;
use App\Models\Pedido;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Capa 2 de reglas/09 para crear pedido. Precios, recargo, total, estado, cliente y
 * empresa nunca se aceptan del cuerpo: los calcula el servidor.
 */
class StorePedidoRequest extends FormRequest
{
    use ConIdempotencyKey;
    use ConItemsYEntrega;

    public function authorize(): bool
    {
        return (bool) $this->user()?->can('create', Pedido::class);
    }

    protected function prepareForValidation(): void
    {
        $this->incorporarIdempotencyKey();
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...$this->reglaIdempotencyKey(),
            ...$this->reglasItemsYEntrega(),
            'metodo_pago' => ['required', Rule::enum(MetodoPago::class)],
            'notas' => ['nullable', 'string', 'max:500'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            ...$this->atributosItemsYEntrega(),
            'metodo_pago' => 'método de pago',
            'notas' => 'notas',
        ];
    }
}
