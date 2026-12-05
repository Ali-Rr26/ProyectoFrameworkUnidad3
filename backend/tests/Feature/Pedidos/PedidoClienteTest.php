<?php

namespace Tests\Feature\Pedidos;

use App\Enums\Rol;
use App\Models\Categoria;
use App\Models\Empresa;
use App\Models\Pedido;
use App\Models\Producto;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Creación y consulta de pedidos por el Cliente (spec §1.3, §1.4, §4.9.5). */
class PedidoClienteTest extends TestCase
{
    use PreparaPedidos;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->prepararEscenario();
    }

    public function test_crea_pedido_con_total_del_servidor_descuenta_stock_y_deja_pago_pendiente(): void
    {
        $this->pedir(3, 'tarjeta', null, ['total' => '0.01', 'estado' => 'entregado'])
            ->assertCreated()
            ->assertJsonPath('data.estado', 'pendiente')
            ->assertJsonPath('data.total', '7.50')
            ->assertJsonPath('data.items.0.subtotal', '7.50')
            ->assertJsonPath('data.pago.metodo', 'tarjeta')
            ->assertJsonPath('data.pago.estado', 'pendiente')
            ->assertJsonPath('data.empresa.slug', $this->empresa->slug)
            ->assertJsonMissingPath('data.cliente')
            ->assertJsonMissingPath('data.id');

        $this->assertSame(7, $this->producto->fresh()?->stock);
        $this->assertDatabaseHas('historial_estados', ['a' => 'pendiente', 'user_id' => $this->cliente->id]);
    }

    public function test_misma_clave_de_idempotencia_no_duplica_el_pedido(): void
    {
        $clave = (string) Str::uuid();
        $uuid = $this->pedir(2, 'tarjeta', $clave)->assertCreated()->json('data.uuid');

        $this->pedir(2, 'tarjeta', $clave)->assertOk()->assertJsonPath('data.uuid', $uuid);

        $this->assertSame(1, Pedido::query()->count());
        $this->assertSame(8, $this->producto->fresh()?->stock);
    }

    public function test_sin_clave_de_idempotencia_o_datos_invalidos_responde_422(): void
    {
        $this->actingAs($this->cliente)->postJson("/api/cliente/empresas/{$this->empresa->slug}/pedidos", [
            'items' => [['producto' => $this->producto->uuid, 'cantidad' => 0]],
            'metodo_pago' => 'cheque',
        ])->assertUnprocessable()
            ->assertJsonPath('code', 'VALIDACION')
            ->assertJsonValidationErrors(['idempotency_key', 'items.0.cantidad', 'metodo_pago']);
    }

    public function test_producto_de_otra_empresa_no_es_valido(): void
    {
        $ajeno = Producto::factory()->for(Categoria::factory()->for(Empresa::factory()))->conStock(5)->create();

        $this->actingAs($this->cliente)->withHeader('Idempotency-Key', (string) Str::uuid())
            ->postJson("/api/cliente/empresas/{$this->empresa->slug}/pedidos", [
                'items' => [['producto' => $ajeno->uuid, 'cantidad' => 1]],
                'metodo_pago' => 'efectivo',
            ])->assertUnprocessable()->assertJsonValidationErrors('items.0.producto');
    }

    public function test_stock_insuficiente_responde_409_y_no_deja_rastro(): void
    {
        $otro = Producto::factory()->for($this->producto->categoria)->conStock(10)->create();

        $this->actingAs($this->cliente)->withHeader('Idempotency-Key', (string) Str::uuid())
            ->postJson("/api/cliente/empresas/{$this->empresa->slug}/pedidos", [
                'items' => [
                    ['producto' => $otro->uuid, 'cantidad' => 2],
                    ['producto' => $this->producto->uuid, 'cantidad' => 11],
                ],
                'metodo_pago' => 'tarjeta',
            ])->assertStatus(409)->assertJsonPath('code', 'STOCK_INSUFICIENTE');

        $this->assertSame(10, $otro->fresh()?->stock);
        $this->assertSame(0, Pedido::query()->count());
    }

    public function test_producto_no_disponible_responde_409(): void
    {
        $this->producto->update(['disponible' => false]);

        $this->pedir()->assertStatus(409)->assertJsonPath('code', 'PRODUCTO_NO_DISPONIBLE');
    }

    public function test_fuera_del_horario_de_pedidos_responde_403(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-07 18:45', 'America/Guayaquil'));

        $this->pedir()->assertForbidden()->assertJsonPath('code', 'FUERA_DE_HORARIO');
    }

    public function test_el_personal_no_crea_pedidos_y_la_empresa_suspendida_da_404(): void
    {
        $this->actingAs($this->personal(Rol::Operador, $this->empresa))
            ->withHeader('Idempotency-Key', (string) Str::uuid())
            ->postJson("/api/cliente/empresas/{$this->empresa->slug}/pedidos", [
                'items' => [['producto' => $this->producto->uuid, 'cantidad' => 1]], 'metodo_pago' => 'efectivo',
            ])->assertForbidden();

        $this->empresa->update(['activa' => false]);
        $this->pedir()->assertNotFound();
    }

    public function test_el_cliente_ve_solo_sus_pedidos_en_todas_las_cafeterias(): void
    {
        $propio = $this->pedidoCreado();
        $otraEmpresa = Empresa::factory()->conHorario()->create();
        Pedido::factory()->for($otraEmpresa)->for($this->cliente, 'cliente')->create();
        $ajeno = Pedido::factory()->for($this->empresa)->create();

        $this->actingAs($this->cliente)->getJson('/api/cliente/pedidos')
            ->assertOk()->assertJsonCount(2, 'data');

        $this->actingAs($this->cliente)->getJson("/api/cliente/pedidos/{$propio->uuid}")
            ->assertOk()->assertJsonPath('data.historial.0.a', 'pendiente');

        $this->actingAs($this->cliente)->getJson("/api/cliente/pedidos/{$ajeno->uuid}")
            ->assertNotFound()->assertJsonPath('code', 'NO_ENCONTRADO');
    }

    public function test_el_cliente_cancela_solo_pedidos_pendientes_y_se_devuelve_el_stock(): void
    {
        $pedido = $this->pedidoCreado();

        $this->actingAs($this->cliente)->postJson("/api/cliente/pedidos/{$pedido->uuid}/cancelar")
            ->assertOk()->assertJsonPath('data.estado', 'cancelado')->assertJsonPath('data.pago.estado', 'rechazado');
        $this->assertSame(10, $this->producto->fresh()?->stock);

        $this->actingAs($this->cliente)->postJson("/api/cliente/pedidos/{$pedido->uuid}/cancelar")
            ->assertStatus(409);

        $ajeno = Pedido::factory()->for($this->empresa)->create();
        $this->actingAs($this->cliente)->postJson("/api/cliente/pedidos/{$ajeno->uuid}/cancelar")->assertNotFound();
    }

    public function test_el_cliente_cancela_un_pedido_pagado_antes_de_la_preparacion_con_reembolso(): void
    {
        $pedido = $this->pedidoCreado('tarjeta');
        $this->pagarConTarjeta($pedido)->assertOk();

        $this->actingAs($this->cliente)->getJson("/api/cliente/pedidos/{$pedido->uuid}")
            ->assertJsonPath('data.estado', 'confirmado')->assertJsonPath('data.puede_cancelar', true);

        $this->actingAs($this->cliente)->postJson("/api/cliente/pedidos/{$pedido->uuid}/cancelar")
            ->assertOk()
            ->assertJsonPath('data.estado', 'cancelado')
            ->assertJsonPath('data.pago.estado', 'reembolsado')
            ->assertJsonPath('data.puede_cancelar', false);
        $this->assertSame(10, $this->producto->fresh()?->stock);
    }

    public function test_el_cliente_no_cancela_cuando_empezo_la_preparacion(): void
    {
        $pedido = $this->pedidoCreado('efectivo');
        $operador = $this->personal(Rol::Operador, $this->empresa);
        $this->actingAs($operador)->postJson("/api/app/pedidos/{$pedido->uuid}/confirmar")->assertOk();
        $this->actingAs($operador)->postJson("/api/app/pedidos/{$pedido->uuid}/preparar")->assertOk();

        $this->actingAs($this->cliente)->getJson("/api/cliente/pedidos/{$pedido->uuid}")
            ->assertJsonPath('data.puede_cancelar', false)->assertJsonPath('data.estado_etiqueta', 'En preparación');
        $this->actingAs($this->cliente)->postJson("/api/cliente/pedidos/{$pedido->uuid}/cancelar")
            ->assertStatus(409)->assertJsonPath('code', 'OPERACION_NO_PERMITIDA');
    }

    public function test_sin_sesion_responde_401(): void
    {
        $this->getJson('/api/cliente/pedidos')->assertUnauthorized();
    }
}
