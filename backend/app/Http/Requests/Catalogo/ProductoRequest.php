<?php

namespace App\Http\Requests\Catalogo;

use App\Models\Producto;
use App\Support\EmpresaActual;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Alta (POST) y edición parcial (PATCH) de productos. Coincide con la tabla `productos`. */
class ProductoRequest extends FormRequest
{
    public function authorize(): Response
    {
        $producto = $this->route('producto');

        return $producto instanceof Producto ? Gate::inspect('update', $producto) : Gate::inspect('create', Producto::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $requerido = $this->isMethod('post') ? 'required' : 'sometimes';

        return [
            // La categoría debe ser de la empresa actual (reglas/09 «Referencias acotadas»).
            'categoria' => [$requerido, 'uuid', Rule::exists('categorias', 'uuid')->where('empresa_id', app(EmpresaActual::class)->id())],
            'nombre' => [$requerido, 'string', 'min:2', 'max:120'],
            'descripcion' => ['sometimes', 'nullable', 'string', 'max:500'],
            'precio' => [$requerido, 'numeric', 'decimal:0,2', 'gt:0', 'max:99999999.99'],
            'stock' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:1000000'],
            'disponible' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Datos validados con la categoría traducida a su id interno.
     *
     * @return array<string, mixed>
     */
    public function datos(): array
    {
        $datos = $this->validated();

        if (isset($datos['categoria'])) {
            $datos['categoria_id'] = app(EmpresaActual::class)->obtener()->categorias()->where('uuid', $datos['categoria'])->value('id');
        }

        return Arr::except($datos, 'categoria');
    }
}
