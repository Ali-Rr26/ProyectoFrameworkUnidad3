<?php

namespace App\Http\Requests\Envios;

use App\Models\ZonaEnvio;
use App\Support\EmpresaActual;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Alta (POST) y edición parcial (PATCH) de zonas de envío (Administrador). */
class ZonaEnvioRequest extends FormRequest
{
    public function authorize(): Response
    {
        $zona = $this->route('zona');

        return $zona instanceof ZonaEnvio ? Gate::inspect('update', $zona) : Gate::inspect('create', ZonaEnvio::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $requerido = $this->isMethod('post') ? 'required' : 'sometimes';
        $zona = $this->route('zona');

        return [
            'nombre' => [$requerido, 'string', 'min:2', 'max:100', Rule::unique('zonas_envio', 'nombre')
                ->where('empresa_id', app(EmpresaActual::class)->id())
                ->ignore($zona instanceof ZonaEnvio ? $zona->id : null)],
            'costo' => [$requerido, 'numeric', 'decimal:0,2', 'min:0', 'max:999'],
            'activa' => ['sometimes', 'boolean'],
        ];
    }
}
