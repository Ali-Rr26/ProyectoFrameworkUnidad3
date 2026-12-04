<?php

namespace App\Http\Requests\Pedidos;

use App\Enums\MetodoPago;
use App\Models\Pedido;
use App\Support\EmpresaActual;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Capa 2 de reglas/09 para crear pedido. Precios, total, estado, cliente y empresa
 * nunca se aceptan del cuerpo: los calcula el servidor.
 */
class StorePedidoRequest extends FormRequest
{
    use ConIdempotencyKey;

    public function authorize(): bool
    {
        return (bool) $this->user()?->can('create', Pedido::class);
    }

    protected function prepareForValidation(): void
    {
        $this->incorporarIdempotencyKey();
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...$this->reglaIdempotencyKey(),
            'items' => ['required', 'array', 'min:1', 'max:30'],
            'items.*.producto' => ['required', 'uuid', 'distinct',
                Rule::exists('productos', 'uuid')->where('empresa_id', app(EmpresaActual::class)->id())],
            'items.*.cantidad' => ['required', 'integer', 'min:1', 'max:50'],
            'metodo_pago' => ['required', Rule::enum(MetodoPago::class)],
            'notas' => ['nullable', 'string', 'max:500'],
        ];
    }

    /** @return array<string, int> uuid → cantidad */
    public function items(): array
    {
        /** @var list<array{producto: string, cantidad: int|string}> $items */
        $items = $this->validated('items');

        return collect($items)
            ->mapWithKeys(fn (array $item): array => [$item['producto'] => (int) $item['cantidad']])
            ->all();
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'items' => 'productos',
            'items.*.producto' => 'producto',
            'items.*.cantidad' => 'cantidad',
            'metodo_pago' => 'método de pago',
            'notas' => 'notas',
        ];
    }
}
