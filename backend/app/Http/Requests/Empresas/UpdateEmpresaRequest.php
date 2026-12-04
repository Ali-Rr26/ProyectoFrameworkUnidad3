<?php

namespace App\Http\Requests\Empresas;

use App\Models\Empresa;
use Illuminate\Foundation\Http\FormRequest;

class UpdateEmpresaRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        ReglasEmpresa::normalizarSlug($this);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var Empresa $empresa */
        $empresa = $this->route('empresa');

        return array_map(
            fn (array $reglas): array => ['sometimes', ...$reglas],
            ReglasEmpresa::datos($empresa->id),
        );
    }
}
