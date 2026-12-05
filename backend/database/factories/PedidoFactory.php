<?php

namespace Database\Factories;

use App\Enums\EstadoPedido;
use App\Models\Empresa;
use App\Models\Pedido;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Pedido sin líneas ni pago, para pruebas de listados y aislamiento. Los pedidos con
 * stock, total y pago se crean con PedidoService (o el endpoint), como en producción.
 *
 * @extends Factory<Pedido>
 */
class PedidoFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'empresa_id' => Empresa::factory(),
            'user_id' => User::factory(),
            'codigo' => 'P-'.strtoupper(Str::random(6)),
            'estado' => EstadoPedido::Pendiente,
            'subtotal' => '5.00',
            'total' => '5.00',
            'idempotency_key' => (string) Str::uuid(),
        ];
    }
}
