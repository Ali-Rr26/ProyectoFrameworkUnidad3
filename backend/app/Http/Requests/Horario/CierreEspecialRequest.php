<?php

namespace App\Http\Requests\Horario;

use App\Enums\Permiso;
use App\Support\EmpresaActual;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CierreEspecialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(Permiso::ConfiguracionGestionar->value);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'fecha' => ['required', 'date_format:Y-m-d', 'after_or_equal:today',
                Rule::unique('cierres_especiales', 'fecha')->where('empresa_id', app(EmpresaActual::class)->id())],
            'motivo' => ['required', 'string', 'min:3', 'max:200'],
        ];
    }
}
