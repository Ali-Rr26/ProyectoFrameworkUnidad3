<?php

namespace App\Http\Requests\Envios;

use App\Http\Requests\Usuarios\ReglasUsuario;
use App\Models\Direccion;
use App\Models\Pedido;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/** Dirección del cliente: alta (POST, máx. 10) y edición parcial (PATCH). */
class DireccionRequest extends FormRequest
{
    public const MAXIMO = 10;

    /** Solo clientes; la dirección de otro cliente no existe para él (404). */
    public function authorize(): Response
    {
        $direccion = $this->route('direccion');

        if ($direccion instanceof Direccion && $direccion->user_id !== $this->user()?->getAuthIdentifier()) {
            return Response::denyAsNotFound();
        }

        return Gate::inspect('create', Pedido::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $requerido = $this->isMethod('post') ? 'required' : 'sometimes';

        return [
            'alias' => [$requerido, 'string', 'min:2', 'max:50'],
            'calle' => [$requerido, 'string', 'min:5', 'max:200'],
            'referencia' => ['sometimes', 'nullable', 'string', 'max:200'],
            'telefono' => [$requerido, ...array_slice(ReglasUsuario::telefono(), 1)],
        ];
    }
}
