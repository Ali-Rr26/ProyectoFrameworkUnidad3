<?php

namespace App\Http\Requests\Usuarios;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUsuarioRequest extends FormRequest
{
    /** Corre antes de validar: sin permiso → 403 antes que 422. */
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('create', User::class);
    }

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
            // Solo roles de personal de rango inferior al de quien asigna (spec §4.9.5).
            'rol' => ['required', 'string', Rule::in(Role::slugsAsignablesPor($this->user()))],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['rol.in' => 'No puede asignar ese rol.'];
    }
}
