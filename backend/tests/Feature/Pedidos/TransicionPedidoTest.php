<?php

namespace Tests\Feature\Pedidos;

use App\Enums\EstadoPago;
use App\Enums\Rol;
use App\Models\Empresa;
use App\Models\Pedido;
use App\Notifications\EstadoPedidoNotification;
use App\Notifications\PagoRechazadoNotification;
use App\Notifications\PagoReembolsadoNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** Ciclo de vida del pedido por el personal (spec §1.3) y aislamiento (§4.9.5). */
class TransicionPedidoTest extends TestCase
{
    use PreparaPedidos;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->prepararEscenario();
        Notification::fake();
    }

    private function url(Pedido $pedido, string $accion): string
    {
        return "/api/app/pedidos/{$pedido->uuid}/{$accion}";
    }

    public function test_flujo_completo_en_efectivo_registra_el_pago_al_entregar(): void
    {
        $pedido = $this->pedidoCreado('efectivo');
        $operador = $this->personal(Rol::Operador, $this->empresa);

        $this->actingAs($operador)->postJson($this->url($pedido, 'confirmar'))->assertOk()->assertJsonPath('data.estado', 'confirmado');
        $this->actingAs($operador)->postJson($this->url($pedido, 'preparar'))->assertOk()->assertJsonPath('data.estado', 'en_preparacion');
        $this->actingAs($operador)->postJson($this->url($pedido, 'listo'))->assertOk()->assertJsonPath('data.estado', 'listo');
        $this->actingAs($operador)->postJson($this->url($pedido, 'entregar'))->assertOk()
            ->assertJsonPath('data.estado', 'entregado')
            ->assertJsonPath('data.pago.estado', 'aprobado')
            ->assertJsonPath('data.cliente.email', $this->cliente->email)
            ->assertJsonCount(5, 'data.historial');

        Notification::assertSentTo($this->cliente, EstadoPedidoNotification::class, 2); // confirmado y listo
    }

    public function test_transicion_no_permitida_responde_409(): void
    {
        $pedido = $this->pedidoCreado('efectivo');
        $operador = $this->personal(Rol::Operador, $this->empresa);

        $this->actingAs($operador)->postJson($this->url($pedido, 'entregar'))
            ->assertStatus(409)->assertJsonPath('code', 'TRANSICION_NO_PERMITIDA');
    }

    public function test_tarjeta_o_transferencia_no_se_confirman_manualmente(): void
    {
        $pedido = $this->pedidoCreado('tarjeta');

        $this->actingAs($this->personal(Rol::Operador, $this->empresa))->postJson($this->url($pedido, 'confirmar'))
            ->assertStatus(409)->assertJsonPath('code', 'OPERACION_NO_PERMITIDA');
    }

    public function test_el_cliente_no_procesa_pedidos(): void
    {
        $pedido = $this->pedidoCreado('efectivo');

        $this->actingAs($this->cliente)->postJson($this->url($pedido, 'confirmar'))->assertForbidden();
    }

    public function test_operador_cancela_pendiente_pero_no_confirmado(): void
    {
        $operador = $this->personal(Rol::Operador, $this->empresa);
        $pendiente = $this->pedidoCreado('efectivo');

        $this->actingAs($operador)->postJson($this->url($pendiente, 'cancelar'))->assertOk()->assertJsonPath('data.estado', 'cancelado');
        $this->assertSame(10, $this->producto->fresh()?->stock);
        Notification::assertNotSentTo($this->cliente, PagoRechazadoNotification::class);

        $confirmado = $this->pedidoCreado('efectivo');
        $this->actingAs($operador)->postJson($this->url($confirmado, 'confirmar'))->assertOk();
        $this->actingAs($operador)->postJson($this->url($confirmado, 'cancelar'), ['motivo' => 'Sin insumos'])->assertForbidden();
    }

    public function test_supervisor_cancela_confirmado_con_motivo_y_reembolsa_la_tarjeta(): void
    {
        $pedido = $this->pedidoCreado('tarjeta');
        $this->pagarConTarjeta($pedido)->assertOk()->assertJsonPath('data.estado', 'aprobado');
        $supervisor = $this->personal(Rol::Supervisor, $this->empresa);

        $this->actingAs($supervisor)->postJson($this->url($pedido, 'cancelar'))
            ->assertUnprocessable()->assertJsonValidationErrors('motivo');

        $this->actingAs($supervisor)->postJson($this->url($pedido, 'cancelar'), ['motivo' => 'Sin insumos'])
            ->assertOk()
            ->assertJsonPath('data.estado', 'cancelado')
            ->assertJsonPath('data.pago.estado', 'reembolsado');

        $this->assertSame(10, $this->producto->fresh()?->stock);
        $this->assertDatabaseHas('audit_logs', ['accion' => 'pedido_cancelado', 'user_id' => $supervisor->id]);
        // Correo de cancelación con «reembolso en proceso» y, tras la pasarela, el de reembolso.
        Notification::assertSentTo($this->cliente, EstadoPedidoNotification::class,
            fn (EstadoPedidoNotification $n): bool => $n->pago === EstadoPago::PorReembolsar);
        Notification::assertSentTo($this->cliente, PagoReembolsadoNotification::class);
    }

    public function test_solo_el_supervisor_anula_un_pedido_entregado_con_motivo(): void
    {
        $pedido = $this->pedidoCreado('efectivo');
        $operador = $this->personal(Rol::Operador, $this->empresa);
        foreach (['confirmar', 'preparar', 'listo', 'entregar'] as $accion) {
            $this->actingAs($operador)->postJson($this->url($pedido, $accion))->assertOk();
        }

        $this->actingAs($operador)->postJson($this->url($pedido, 'anular'), ['motivo' => 'Error'])->assertForbidden();

        $supervisor = $this->personal(Rol::Supervisor, $this->empresa);
        $this->actingAs($supervisor)->postJson($this->url($pedido, 'anular'))->assertUnprocessable();
        $this->actingAs($supervisor)->postJson($this->url($pedido, 'anular'), ['motivo' => 'Producto en mal estado'])
            ->assertOk()->assertJsonPath('data.estado', 'anulado')->assertJsonPath('data.pago.estado', 'por_reembolsar');

        // Efectivo: el Supervisor devuelve el dinero en caja y lo confirma.
        $pago = $pedido->pagos()->firstOrFail();
        $this->actingAs($operador)->postJson("/api/app/pagos/{$pago->uuid}/reembolsar")->assertForbidden();
        $this->actingAs($supervisor)->postJson("/api/app/pagos/{$pago->uuid}/reembolsar", ['motivo' => 'Devuelto en caja'])
            ->assertOk()->assertJsonPath('data.estado', 'reembolsado')->assertJsonPath('data.estado_etiqueta', 'Reembolsado');
        $this->actingAs($supervisor)->postJson("/api/app/pagos/{$pago->uuid}/reembolsar")->assertStatus(409);
        $this->assertDatabaseHas('audit_logs', ['accion' => 'pago_reembolsado', 'user_id' => $supervisor->id]);
        Notification::assertSentTo($this->cliente, PagoReembolsadoNotification::class);
    }

    public function test_put_estado_usa_las_mismas_reglas_que_las_rutas_por_accion(): void
    {
        $pedido = $this->pedidoCreado('efectivo');
        $operador = $this->personal(Rol::Operador, $this->empresa);
        $estado = fn (array $cuerpo) => $this->actingAs($operador)->putJson($this->url($pedido, 'estado'), $cuerpo);

        $estado(['estado' => 'entregado'])->assertStatus(409)->assertJsonPath('code', 'TRANSICION_NO_PERMITIDA');
        $estado(['estado' => 'pendiente'])->assertUnprocessable()->assertJsonValidationErrors('estado');
        $estado(['estado' => 'confirmado'])->assertOk()->assertJsonPath('data.estado', 'confirmado');
        $estado(['estado' => 'cancelado', 'motivo' => 'Sin insumos'])->assertForbidden(); // solo Supervisor

        $supervisor = $this->personal(Rol::Supervisor, $this->empresa);
        $this->actingAs($supervisor)->putJson($this->url($pedido, 'estado'), ['estado' => 'cancelado'])
            ->assertUnprocessable()->assertJsonValidationErrors('motivo');
        $this->actingAs($supervisor)->putJson($this->url($pedido, 'estado'), ['estado' => 'cancelado', 'motivo' => 'Sin insumos'])
            ->assertOk()->assertJsonPath('data.estado', 'cancelado');

        $ajeno = Pedido::factory()->for(Empresa::factory())->create();
        $this->actingAs($operador)->putJson($this->url($ajeno, 'estado'), ['estado' => 'confirmado'])->assertNotFound();
    }

    public function test_listado_filtra_por_estado_y_no_muestra_otras_empresas(): void
    {
        $this->pedidoCreado('efectivo');
        Pedido::factory()->for($this->empresa)->create(['estado' => 'cancelado']);
        $ajeno = Pedido::factory()->for(Empresa::factory())->create();
        $operador = $this->personal(Rol::Operador, $this->empresa);

        $this->actingAs($operador)->getJson('/api/app/pedidos')->assertOk()->assertJsonCount(2, 'data');
        $this->actingAs($operador)->getJson('/api/app/pedidos?estado=pendiente')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.cliente.nombre', $this->cliente->nombre);

        $this->actingAs($operador)->getJson("/api/app/pedidos/{$ajeno->uuid}")->assertNotFound();
        $this->actingAs($operador)->postJson($this->url($ajeno, 'cancelar'))->assertNotFound();
    }
}
