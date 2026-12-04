<?php

namespace App\Http\Requests\Pedidos;

use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/** Comprobante de transferencia: JPG, PNG o PDF de hasta 5 MB (spec §1.5). */
class ComprobanteRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::inspect('pagar', $this->route('pedido'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['comprobante' => ['required', 'file', 'mimetypes:image/jpeg,image/png,application/pdf', 'max:5120']];
    }
}
