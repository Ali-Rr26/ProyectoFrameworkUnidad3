<?php

namespace App\Http\Requests\Catalogo;

use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class ImagenProductoRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::inspect('update', $this->route('producto'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        // Tipo por contenido (MIME) y tamaño máximo 2 MB (reglas/10).
        return ['imagen' => ['required', 'file', 'mimetypes:image/jpeg,image/png,image/webp', 'max:2048', 'dimensions:max_width=4000,max_height=4000']];
    }
}
