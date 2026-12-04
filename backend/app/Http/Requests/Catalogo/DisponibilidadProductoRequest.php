<?php

namespace App\Http\Requests\Catalogo;

use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/** Supervisor: marcar agotado/disponible y ajustar stock (spec §4.9.2 punto 5). */
class DisponibilidadProductoRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::inspect('gestionarDisponibilidad', $this->route('producto'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'disponible' => ['required_without:stock', 'boolean'],
            'stock' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:1000000'],
        ];
    }
}
