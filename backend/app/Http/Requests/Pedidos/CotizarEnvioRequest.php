<?php

namespace App\Http\Requests\Pedidos;

use App\Models\Pedido;
use Illuminate\Foundation\Http\FormRequest;

/** Cotización del pedido (subtotal, envío y total) antes de crearlo. */
class CotizarEnvioRequest extends FormRequest
{
    use ConItemsYEntrega;

    public function authorize(): bool
    {
        return (bool) $this->user()?->can('create', Pedido::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return $this->reglasItemsYEntrega();
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return $this->atributosItemsYEntrega();
    }
}
