<?php

namespace App\Http\Requests\Pedidos;

use App\Enums\Rol;
use App\Models\Role;
use App\Models\User;
use App\Support\EmpresaActual;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** El repartidor debe ser un usuario activo con rol Repartidor de la misma empresa. */
class AsignarRepartidorRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::inspect('procesar', $this->route('pedido'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'repartidor' => ['required', 'uuid', Rule::exists('users', 'uuid')
                ->where('empresa_id', app(EmpresaActual::class)->id())
                ->where('role_id', Role::porRol(Rol::Repartidor)->id)
                ->where('is_active', true)],
        ];
    }

    public function repartidor(): User
    {
        return User::query()->where('uuid', $this->validated('repartidor'))->firstOrFail();
    }
}
