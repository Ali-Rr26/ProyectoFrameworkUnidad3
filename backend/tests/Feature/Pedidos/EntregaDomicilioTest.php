<?php

namespace Tests\Feature\Pedidos;

use App\Enums\Rol;
use App\Models\Direccion;
use App\Models\Empresa;
use App\Models\Pedido;
use App\Models\User;
use App\Models\ZonaEnvio;
use App\Notifications\EstadoPedidoNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** Entrega a domicilio: recargo por zona, estado en camino y repartidor (caso práctico U3 T4). */
class EntregaDomicilioTest extends TestCase
{
    use PreparaPedidos;
    use RefreshDatabase;

    private ZonaEnvio $zona;

    private Direccion $direccion;

    protected function setUp(): void
    {
        parent::setUp();
        $this->prepararEscenario();
        Notification::fake();
        $this->empresa->configuracion()->updateOrCreate([], [
            'entrega_domicilio' => true, 'pedido_minimo_domicilio' => '3.00', 'envio_gratis_desde' => '20.00',
        ]);
        $this->zona = $this->zonaDe($this->empresa, '1.50');
        $this->direccion = $this->cliente->direcciones()->create([
            'alias' => 'Casa', 'calle' => 'Av. Ficticia 123', 'referencia' => 'Portón azul', 'telefono' => '0990000000',
        ]);
    }

    private function zonaDe(Empresa $empresa, string $costo, string $nombre = 'Centro'): ZonaEnvio
    {
        $zona = new ZonaEnvio(['nombre' => $nombre, 'costo' => $costo]);
        $zona->empresa()->associate($empresa)->save();

        return $zona;
    }

    /** @return array<string, string> */
    private function domicilio(?ZonaEnvio $zona = null): array
    {
        return ['tipo_entrega' => 'domicilio', 'zona' => ($zona ?? $this->zona)->uuid, 'direccion' => $this->direccion->uuid];
    }

    private function url(Pedido $pedido, string $accion): string
    {
        return "/api/app/pedidos/{$pedido->uuid}/{$accion}";
    }

    public function test_pedido_a_domicilio_suma_el_recargo_y_copia_la_direccion(): void
    {
        $this->pedir(2, 'efectivo', null, [...$this->domicilio(), 'costo_envio' => '0.00'])
            ->assertCreated()
            ->assertJsonPath('data.tipo_entrega', 'domicilio')
            ->assertJsonPath('data.subtotal', '5.00')
            ->assertJsonPath('data.costo_envio', '1.50')
            ->assertJsonPath('data.total', '6.50')
            ->assertJsonPath('data.direccion_entrega.calle', 'Av. Ficticia 123')
            ->assertJsonPath('data.direccion_entrega.zona', 'Centro')
            ->assertJsonPath('data.pago.monto', '6.50');

        // La copia no cambia si el cliente edita su libreta.
        $this->actingAs($this->cliente)->patchJson("/api/cliente/direcciones/{$this->direccion->uuid}", ['calle' => 'Otra calle 456'])->assertOk();
        $this->assertSame('Av. Ficticia 123', Pedido::query()->firstOrFail()->direccion_entrega['calle'] ?? null);
    }

    public function test_retiro_no_tiene_recargo_y_cotizar_no_reserva_stock(): void
    {
        $this->pedir(2, 'efectivo')->assertCreated()
            ->assertJsonPath('data.tipo_entrega', 'retiro')->assertJsonPath('data.costo_envio', '0.00')->assertJsonPath('data.total', '5.00');

        $this->actingAs($this->cliente)->postJson("/api/cliente/empresas/{$this->empresa->slug}/envio/cotizar", [
            'items' => [['producto' => $this->producto->uuid, 'cantidad' => 8]], ...$this->domicilio(),
        ])->assertOk()->assertExactJson(['data' => ['subtotal' => '20.00', 'costo_envio' => '0.00', 'total' => '20.00']]);

        $this->assertSame(8, $this->producto->fresh()?->stock);
    }

    public function test_pedido_minimo_y_domicilio_desactivado_responden_409(): void
    {
        $this->pedir(1, 'efectivo', null, $this->domicilio())->assertStatus(409)->assertJsonPath('code', 'OPERACION_NO_PERMITIDA');

        $this->empresa->configuracion()->update(['entrega_domicilio' => false]);
        $this->pedir(2, 'efectivo', null, $this->domicilio())->assertStatus(409);
        $this->assertSame(10, $this->producto->fresh()?->stock);
    }

    public function test_zona_de_otra_empresa_o_direccion_ajena_responden_422(): void
    {
        $ajena = $this->zonaDe(Empresa::factory()->create(), '0.50');
        $this->pedir(2, 'efectivo', null, $this->domicilio($ajena))->assertUnprocessable()->assertJsonValidationErrors('zona');

        $otro = User::factory()->create();
        $direccionAjena = $otro->direcciones()->create(['alias' => 'Ajena', 'calle' => 'Calle Ajena 1', 'telefono' => '0991111111']);
        $this->pedir(2, 'efectivo', null, [...$this->domicilio(), 'direccion' => $direccionAjena->uuid])
            ->assertUnprocessable()->assertJsonValidationErrors('direccion');

        $this->pedir(2, 'efectivo', null, ['tipo_entrega' => 'domicilio'])->assertUnprocessable()->assertJsonValidationErrors(['zona', 'direccion']);
        $this->actingAs($this->cliente)->deleteJson("/api/cliente/direcciones/{$direccionAjena->uuid}")->assertNotFound();
    }

    public function test_flujo_con_repartidor_en_camino_y_entrega(): void
    {
        $uuid = $this->pedir(2, 'efectivo', null, $this->domicilio())->json('data.uuid');
        $pedido = Pedido::query()->where('uuid', $uuid)->firstOrFail();
        $operador = $this->personal(Rol::Operador, $this->empresa);
        $repartidor = $this->personal(Rol::Repartidor, $this->empresa);

        foreach (['confirmar', 'preparar', 'listo'] as $accion) {
            $this->actingAs($operador)->postJson($this->url($pedido, $accion))->assertOk();
        }
        $this->actingAs($operador)->postJson($this->url($pedido, 'entregar'))->assertStatus(409); // domicilio no se retira
        $this->actingAs($operador)->postJson($this->url($pedido, 'en-camino'))->assertStatus(409); // sin repartidor

        // El repartidor no ve pedidos que no le asignaron.
        $this->actingAs($repartidor)->getJson('/api/app/pedidos')->assertOk()->assertJsonCount(0, 'data');
        $this->actingAs($repartidor)->getJson("/api/app/pedidos/{$pedido->uuid}")->assertNotFound();

        $ajeno = $this->personal(Rol::Repartidor, Empresa::factory()->create());
        $this->actingAs($operador)->postJson($this->url($pedido, 'repartidor'), ['repartidor' => $ajeno->uuid])
            ->assertUnprocessable()->assertJsonValidationErrors('repartidor');
        $this->actingAs($operador)->postJson($this->url($pedido, 'repartidor'), ['repartidor' => $repartidor->uuid])
            ->assertOk()->assertJsonPath('data.repartidor.uuid', $repartidor->uuid)->assertJsonPath('data.estado_etiqueta', 'Listo para enviar');

        $this->actingAs($repartidor)->getJson('/api/app/pedidos')->assertOk()->assertJsonCount(1, 'data');
        $this->actingAs($repartidor)->putJson($this->url($pedido, 'estado'), ['estado' => 'en_camino'])
            ->assertOk()->assertJsonPath('data.estado', 'en_camino')->assertJsonPath('data.estado_etiqueta', 'En camino');
        $this->actingAs($repartidor)->postJson($this->url($pedido, 'cancelar'), ['motivo' => 'Sin respuesta'])->assertForbidden();
        $this->actingAs($repartidor)->postJson($this->url($pedido, 'entregar'))
            ->assertOk()->assertJsonPath('data.estado', 'entregado')->assertJsonPath('data.pago.estado', 'aprobado');

        // Correos: confirmado y en camino; «listo» es interno en domicilio.
        Notification::assertSentTo($this->cliente, EstadoPedidoNotification::class, 2);
    }

    public function test_retiro_no_pasa_por_en_camino(): void
    {
        $pedido = $this->pedidoCreado('efectivo');
        $operador = $this->personal(Rol::Operador, $this->empresa);
        foreach (['confirmar', 'preparar', 'listo'] as $accion) {
            $this->actingAs($operador)->postJson($this->url($pedido, $accion))->assertOk();
        }

        $this->actingAs($operador)->postJson($this->url($pedido, 'en-camino'))->assertStatus(409)->assertJsonPath('code', 'TRANSICION_NO_PERMITIDA');
        $this->actingAs($operador)->postJson($this->url($pedido, 'repartidor'), [
            'repartidor' => $this->personal(Rol::Repartidor, $this->empresa)->uuid,
        ])->assertStatus(409);
    }

    public function test_supervisor_cancela_en_camino_con_motivo_y_devuelve_stock(): void
    {
        $uuid = $this->pedir(2, 'efectivo', null, $this->domicilio())->json('data.uuid');
        $pedido = Pedido::query()->where('uuid', $uuid)->firstOrFail();
        $operador = $this->personal(Rol::Operador, $this->empresa);
        foreach (['confirmar', 'preparar', 'listo'] as $accion) {
            $this->actingAs($operador)->postJson($this->url($pedido, $accion))->assertOk();
        }
        $this->actingAs($operador)->postJson($this->url($pedido, 'repartidor'), ['repartidor' => $this->personal(Rol::Repartidor, $this->empresa)->uuid])->assertOk();
        $this->actingAs($operador)->postJson($this->url($pedido, 'en-camino'))->assertOk();

        $supervisor = $this->personal(Rol::Supervisor, $this->empresa);
        $this->actingAs($supervisor)->postJson($this->url($pedido, 'cancelar'))->assertUnprocessable()->assertJsonValidationErrors('motivo');
        $this->actingAs($supervisor)->postJson($this->url($pedido, 'cancelar'), ['motivo' => 'Cliente ausente'])
            ->assertOk()->assertJsonPath('data.estado', 'cancelado');
        $this->assertSame(10, $this->producto->fresh()?->stock);
    }

    public function test_zonas_por_empresa_y_opciones_publicas(): void
    {
        $admin = $this->personal(Rol::Administrador, $this->empresa);
        $this->actingAs($admin)->postJson('/api/app/zonas-envio', ['nombre' => 'Norte', 'costo' => '2.50'])
            ->assertCreated()->assertJsonPath('data.costo', '2.50');
        $this->actingAs($admin)->postJson('/api/app/zonas-envio', ['nombre' => 'Norte', 'costo' => '1'])
            ->assertUnprocessable()->assertJsonValidationErrors('nombre');
        $this->actingAs($this->personal(Rol::Operador, $this->empresa))->postJson('/api/app/zonas-envio', ['nombre' => 'Sur', 'costo' => '1'])
            ->assertForbidden();

        $otraZona = $this->zonaDe(Empresa::factory()->create(), '0.50', 'Ajena');
        $this->actingAs($admin)->patchJson("/api/app/zonas-envio/{$otraZona->uuid}", ['costo' => '9'])->assertNotFound();
        $this->actingAs($admin)->getJson('/api/app/zonas-envio')->assertOk()->assertJsonCount(2, 'data');

        $this->getJson("/api/public/empresas/{$this->empresa->slug}/entrega")
            ->assertOk()->assertJsonPath('data.domicilio', true)->assertJsonCount(2, 'data.zonas');
    }
}
