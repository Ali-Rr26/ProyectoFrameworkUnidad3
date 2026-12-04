<?php

namespace App\Http\Requests\Horario;

use App\Enums\Permiso;
use Illuminate\Foundation\Http\FormRequest;

/** Horario semanal: uno o varios días (ISO 1 = lunes … 7 = domingo). */
class HorarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(Permiso::ConfiguracionGestionar->value);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'dias' => ['required', 'array', 'min:1', 'max:7'],
            'dias.*.dia_semana' => ['required', 'integer', 'between:1,7', 'distinct'],
            'dias.*.apertura' => ['required', 'date_format:H:i'],
            'dias.*.cierre' => ['required', 'date_format:H:i', 'after:dias.*.apertura'],
            'dias.*.activo' => ['required', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'dias.*.dia_semana' => 'día de la semana',
            'dias.*.apertura' => 'hora de apertura',
            'dias.*.cierre' => 'hora de cierre',
            'dias.*.activo' => 'día activo',
        ];
    }
}
