<?php

namespace App\Http\Requests\Usuarios;

use App\Enums\Permiso;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UpdateUsuarioRequest extends FormRequest
{
    /** Corre antes de validar: usuario de otra empresa → 404, sin permiso → 403. */
    public function authorize(): Response
    {
        return Gate::inspect('update', $this->route('usuario'));
    }

    protected function prepareForValidation(): void
    {
        ReglasUsuario::normalizarEmail($this);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var User $actor */
        $actor = $this->user();
        /** @var User $usuario */
        $usuario = $this->route('usuario');

        return [
            'nombre' => ['sometimes', ...ReglasUsuario::nombre()],
            'email' => ['sometimes', ...ReglasUsuario::email($usuario->id)],
            'telefono' => ReglasUsuario::telefono(),
            'rol' => [
                Rule::prohibitedIf(! $actor->tienePermiso(Permiso::RolesAsignar)),
                'sometimes', 'string', Rule::in(Role::slugsAsignablesPor($actor)),
            ],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'rol.in' => 'No puede asignar ese rol.',
            'rol.prohibited' => 'No tiene permiso para cambiar roles.',
        ];
    }
}
