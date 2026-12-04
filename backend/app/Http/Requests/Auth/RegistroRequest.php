<?php

namespace App\Http\Requests\Auth;

use App\Http\Requests\Usuarios\ReglasUsuario;
use Illuminate\Foundation\Http\FormRequest;

/** El rol no se acepta: el registro público siempre crea Clientes (spec §4.9.5). */
class RegistroRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        ReglasUsuario::normalizarEmail($this);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'nombre' => ReglasUsuario::nombre(),
            'email' => ReglasUsuario::email(),
            'telefono' => ReglasUsuario::telefono(),
            'password' => ReglasUsuario::password(),
        ];
    }
}
