<?php

namespace App\Http\Requests\Auth;

use App\Http\Requests\Usuarios\ReglasUsuario;
use Illuminate\Foundation\Http\FormRequest;

class RestablecerContrasenaRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'token' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ReglasUsuario::password(),
        ];
    }
}
