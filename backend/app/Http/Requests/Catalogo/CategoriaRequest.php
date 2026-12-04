<?php

namespace App\Http\Requests\Catalogo;

use App\Models\Categoria;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/** Alta (POST) y edición parcial (PATCH) de categorías. */
class CategoriaRequest extends FormRequest
{
    public function authorize(): Response
    {
        $categoria = $this->route('categoria');

        return $categoria instanceof Categoria ? Gate::inspect('update', $categoria) : Gate::inspect('create', Categoria::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $requerido = $this->isMethod('post') ? 'required' : 'sometimes';

        return [
            'nombre' => [$requerido, 'string', 'min:2', 'max:80'],
            'orden' => ['sometimes', 'integer', 'min:0', 'max:9999'],
            'activa' => ['sometimes', 'boolean'],
        ];
    }
}
