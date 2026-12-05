<?php

namespace App\Http\Requests\Pedidos;

use App\Enums\TipoEntrega;
use App\Models\User;
use App\Models\ZonaEnvio;
use App\Services\Pedidos\DatosEntrega;
use App\Support\EmpresaActual;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Productos y modalidad de entrega de un pedido; compartido por crear y cotizar. La zona
 * debe ser de la empresa del slug y la dirección, del propio cliente (si no, 422).
 *
 * @mixin FormRequest
 */
trait ConItemsYEntrega
{
    /** @return array<string, mixed> */
    protected function reglasItemsYEntrega(): array
    {
        $empresaId = app(EmpresaActual::class)->id();

        return [
            'items' => ['required', 'array', 'min:1', 'max:30'],
            'items.*.producto' => ['required', 'uuid', 'distinct',
                Rule::exists('productos', 'uuid')->where('empresa_id', $empresaId)],
            'items.*.cantidad' => ['required', 'integer', 'min:1', 'max:50'],
            'tipo_entrega' => ['sometimes', Rule::enum(TipoEntrega::class)],
            'zona' => ['required_if:tipo_entrega,domicilio', 'prohibited_unless:tipo_entrega,domicilio', 'uuid',
                Rule::exists('zonas_envio', 'uuid')->where('empresa_id', $empresaId)->where('activa', true)],
            'direccion' => ['required_if:tipo_entrega,domicilio', 'prohibited_unless:tipo_entrega,domicilio', 'uuid',
                Rule::exists('direcciones', 'uuid')->where('user_id', $this->user()?->getAuthIdentifier())],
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

    public function entrega(): DatosEntrega
    {
        if ($this->enum('tipo_entrega', TipoEntrega::class) !== TipoEntrega::Domicilio) {
            return DatosEntrega::retiro();
        }

        /** @var User $cliente */
        $cliente = $this->user();

        return new DatosEntrega(
            TipoEntrega::Domicilio,
            ZonaEnvio::query()->where('uuid', $this->validated('zona'))->firstOrFail(),
            $cliente->direcciones()->where('uuid', $this->validated('direccion'))->firstOrFail(),
        );
    }

    /** @return array<string, string> */
    protected function atributosItemsYEntrega(): array
    {
        return [
            'items' => 'productos',
            'items.*.producto' => 'producto',
            'items.*.cantidad' => 'cantidad',
            'tipo_entrega' => 'tipo de entrega',
            'zona' => 'zona de entrega',
            'direccion' => 'dirección',
        ];
    }
}
