<?php

namespace App\Http\Requests\Empresas;

use App\Http\Requests\Usuarios\ReglasUsuario;
use Illuminate\Foundation\Http\FormRequest;

class StoreEmpresaRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        ReglasUsuario::normalizarEmail($this, 'administrador.email');
        ReglasEmpresa::normalizarSlug($this);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...ReglasEmpresa::datos(),
            'administrador' => ['required', 'array'],
            'administrador.nombre' => ReglasUsuario::nombre(),
            'administrador.email' => ReglasUsuario::email(),
            'administrador.telefono' => ReglasUsuario::telefono(),
            'administrador.password' => ReglasUsuario::password(),
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'administrador.nombre' => 'nombre del administrador',
            'administrador.email' => 'correo del administrador',
            'administrador.telefono' => 'teléfono del administrador',
            'administrador.password' => 'contraseña del administrador',
        ];
    }
}
