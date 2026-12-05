<?php

namespace Tests\Feature\Pedidos;

use App\Enums\Rol;
use App\Jobs\GenerarComprobantePedido;
use App\Models\Empresa;
use App\Models\User;
use App\Services\Pedidos\ComprobantePedidoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** PDF del pedido generado en cola (caso práctico U3 T4). */
class ComprobantePedidoTest extends TestCase
{
    use PreparaPedidos;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->prepararEscenario();
        Notification::fake();
        Storage::fake('local');
    }

    public function test_al_confirmar_se_encola_y_se_descarga_el_pdf(): void
    {
        $pedido = $this->pedidoCreado('tarjeta');

        $this->actingAs($this->cliente)->getJson("/api/cliente/pedidos/{$pedido->uuid}/comprobante-pdf")
            ->assertStatus(409)->assertJsonPath('code', 'COMPROBANTE_EN_PROCESO');

        $this->pagarConTarjeta($pedido, '4111111111111234')->assertOk();
        Queue::assertPushed(GenerarComprobantePedido::class, fn (GenerarComprobantePedido $job): bool => $job->pedido->is($pedido));

        app(ComprobantePedidoService::class)->generar($pedido->fresh() ?? $pedido);
        Storage::disk('local')->assertExists("empresas/{$this->empresa->uuid}/pedidos/{$pedido->uuid}.pdf");

        $this->actingAs($this->cliente)->get("/api/cliente/pedidos/{$pedido->uuid}/comprobante-pdf")
            ->assertOk()->assertHeader('Content-Type', 'application/pdf')
            ->assertDownload("comprobante-{$pedido->codigo}.pdf");

        $this->actingAs($this->personal(Rol::Operador, $this->empresa))
            ->get("/api/app/pedidos/{$pedido->uuid}/comprobante-pdf")->assertOk();
    }

    public function test_otra_empresa_u_otro_cliente_reciben_404(): void
    {
        $pedido = $this->pedidoCreado('tarjeta');
        $this->pagarConTarjeta($pedido)->assertOk();
        app(ComprobantePedidoService::class)->generar($pedido->fresh() ?? $pedido);

        $this->actingAs($this->personal(Rol::Operador, Empresa::factory()->create()))
            ->getJson("/api/app/pedidos/{$pedido->uuid}/comprobante-pdf")->assertNotFound();
        $this->actingAs(User::factory()->create())
            ->getJson("/api/cliente/pedidos/{$pedido->uuid}/comprobante-pdf")->assertNotFound();
    }
}
