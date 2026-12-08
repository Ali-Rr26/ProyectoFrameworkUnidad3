<?php

namespace App\Http\Requests\Usuarios;

use Illuminate\Validation\Rule;

/** Superadmin: mismas reglas que el alta de personal, más la empresa destino (activa). */
class StoreUsuarioPlataformaRequest extends StoreUsuarioRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'empresa' => ['required', 'uuid', Rule::exists('empresas', 'uuid')->where('activa', true)],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [...parent::messages(), 'empresa.exists' => 'La empresa no existe o está suspendida.'];
    }
}
