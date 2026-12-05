<?php

namespace Tests\Feature\Pedidos;

use App\Models\Categoria;
use App\Models\Empresa;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;

/** Escenario común: empresa abierta (lunes 10:00), un producto con stock y un cliente. */
trait PreparaPedidos
{
    protected Empresa $empresa;

    protected Producto $producto;

    protected User $cliente;

    protected function prepararEscenario(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-07 10:00', 'America/Guayaquil'));
        $this->empresa = Empresa::factory()->conHorario()->create();
        $this->producto = Producto::factory()->for(Categoria::factory()->for($this->empresa))
            ->conStock(10)->create(['precio' => '2.50']);
        $this->cliente = User::factory()->create();
    }

    /** @param  array<string, mixed>  $extra */
    protected function pedir(int $cantidad = 2, string $metodo = 'tarjeta', ?string $clave = null, array $extra = [], ?Empresa $empresa = null): TestResponse
    {
        return $this->actingAs($this->cliente)
            ->withHeader('Idempotency-Key', $clave ?? (string) Str::uuid())
            ->postJson('/api/cliente/empresas/'.($empresa ?? $this->empresa)->slug.'/pedidos', [
                'items' => [['producto' => $this->producto->uuid, 'cantidad' => $cantidad]],
                'metodo_pago' => $metodo,
                ...$extra,
            ]);
    }

    protected function pedidoCreado(string $metodo = 'tarjeta'): Pedido
    {
        $uuid = $this->pedir(2, $metodo)->assertCreated()->json('data.uuid');

        return Pedido::query()->where('uuid', $uuid)->firstOrFail();
    }

    protected function pagarConTarjeta(Pedido $pedido, string $numero = '4111111111111111', ?string $clave = null): TestResponse
    {
        return $this->actingAs($this->cliente)
            ->withHeader('Idempotency-Key', $clave ?? (string) Str::uuid())
            ->postJson("/api/cliente/pedidos/{$pedido->uuid}/pago/tarjeta", [
                'numero' => $numero, 'cvv' => '123', 'vencimiento' => '12/30', 'titular' => 'Ana Prueba',
            ]);
    }
}
