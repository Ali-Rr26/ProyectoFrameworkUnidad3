<?php

namespace App\Http\Requests\Auth;

/** Credenciales y nombre del dispositivo para emitir un token Bearer. */
class TokenRequest extends LoginRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'dispositivo' => ['required', 'string', 'min:2', 'max:100'],
        ];
    }
}
