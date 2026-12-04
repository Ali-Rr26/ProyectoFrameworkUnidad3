<?php

namespace App\Http\Requests\Mesas;

use App\Models\Mesa;
use App\Support\EmpresaActual;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Alta (POST) y edición parcial (PATCH) de mesas. */
class MesaRequest extends FormRequest
{
    public function authorize(): Response
    {
        $mesa = $this->route('mesa');

        return $mesa instanceof Mesa ? Gate::inspect('update', $mesa) : Gate::inspect('create', Mesa::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $requerido = $this->isMethod('post') ? 'required' : 'sometimes';
        $mesa = $this->route('mesa');

        return [
            'numero' => [$requerido, 'integer', 'min:1', 'max:999', Rule::unique('mesas', 'numero')
                ->where('empresa_id', app(EmpresaActual::class)->id())
                ->ignore($mesa instanceof Mesa ? $mesa->id : null)],
            'capacidad' => [$requerido, 'integer', 'min:1', 'max:50'],
            'zona' => ['sometimes', 'nullable', 'string', 'max:60'],
            'activa' => ['sometimes', 'boolean'],
        ];
    }
}
