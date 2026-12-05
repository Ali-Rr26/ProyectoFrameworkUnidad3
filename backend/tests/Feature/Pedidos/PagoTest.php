<?php

namespace Tests\Feature\Pedidos;

use App\Enums\EstadoPago;
use App\Enums\Rol;
use App\Models\Empresa;
use App\Models\Pago;
use App\Models\Pedido;
use App\Notifications\EstadoPedidoNotification;
use App\Notifications\PagoRechazadoNotification;
use App\Notifications\PagoReembolsadoNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Pagos: tarjeta simulada, transferencia con comprobante y su verificación (spec §1.5). */
class PagoTest extends TestCase
{
    use PreparaPedidos;
    use RefreshDatabase;

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    protected function setUp(): void
    {
        parent::setUp();
        $this->prepararEscenario();
        Notification::fake();
        Storage::fake('local');
    }

    public function test_tarjeta_aprobada_confirma_el_pedido_y_solo_guarda_los_ultimos_4(): void
    {
        $pedido = $this->pedidoCreado('tarjeta');

        $this->pagarConTarjeta($pedido, '4111 1111 1111 1234')
            ->assertOk()
            ->assertJsonPath('data.estado', 'aprobado')
            ->assertJsonPath('data.ultimos4', '1234')
            ->assertJsonPath('data.pedido.estado', 'confirmado')
            ->assertJsonMissingPath('data.numero');

        $this->assertSame('confirmado', $pedido->fresh()?->estado->value);
        $fila = (array) Pago::query()->toBase()->first();
        $this->assertStringNotContainsString('4111111111111234', json_encode($fila, JSON_THROW_ON_ERROR));
        Notification::assertSentTo($this->cliente, EstadoPedidoNotification::class);
    }

    public function test_tarjeta_rechazada_permite_reintentar(): void
    {
        $pedido = $this->pedidoCreado('tarjeta');

        $this->pagarConTarjeta($pedido, '4000000000000000')
            ->assertOk()
            ->assertJsonPath('data.estado', 'rechazado')
            ->assertJsonPath('data.motivo_rechazo', 'Fondos insuficientes.');
        $this->assertSame('pendiente', $pedido->fresh()?->estado->value);
        Notification::assertSentTo($this->cliente, PagoRechazadoNotification::class);

        $this->pagarConTarjeta($pedido)->assertOk()->assertJsonPath('data.estado', 'aprobado');
        $this->assertSame(2, $pedido->pagos()->count());
    }

    public function test_pago_con_la_misma_clave_no_cobra_dos_veces(): void
    {
        $pedido = $this->pedidoCreado('tarjeta');
        $clave = (string) Str::uuid();

        $uuid = $this->pagarConTarjeta($pedido, '4111111111111111', $clave)->assertOk()->json('data.uuid');
        $this->pagarConTarjeta($pedido, '4111111111111111', $clave)->assertOk()->assertJsonPath('data.uuid', $uuid);

        $this->pagarConTarjeta($pedido)->assertStatus(409);
        $this->assertSame(1, $pedido->pagos()->count());
    }

    public function test_tarjeta_vencida_o_invalida_responde_422(): void
    {
        $pedido = $this->pedidoCreado('tarjeta');

        $this->actingAs($this->cliente)->withHeader('Idempotency-Key', (string) Str::uuid())
            ->postJson("/api/cliente/pedidos/{$pedido->uuid}/pago/tarjeta", [
                'numero' => '41', 'cvv' => '1', 'vencimiento' => '01/20', 'titular' => 'Ana',
            ])->assertUnprocessable()->assertJsonValidationErrors(['numero', 'cvv', 'vencimiento']);
    }

    public function test_no_se_paga_el_pedido_de_otro_cliente(): void
    {
        $ajeno = Pedido::factory()->for($this->empresa)->create();

        $this->pagarConTarjeta($ajeno)->assertNotFound();
    }

    public function test_transferencia_en_revision_y_aprobacion_por_el_operador(): void
    {
        $pedido = $this->pedidoCreado('transferencia');
        $archivo = UploadedFile::fake()->createWithContent('comprobante.png', base64_decode(self::PNG));

        $pago = $this->actingAs($this->cliente)
            ->postJson("/api/cliente/pedidos/{$pedido->uuid}/pago/comprobante", ['comprobante' => $archivo])
            ->assertCreated()
            ->assertJsonPath('data.estado', 'en_revision')
            ->assertJsonPath('data.tiene_comprobante', true)
            ->assertJsonMissingPath('data.comprobante_path')
            ->json('data.uuid');

        $this->actingAs($this->cliente)->getJson("/api/cliente/pagos/{$pago}/comprobante")->assertOk();

        $operador = $this->personal(Rol::Operador, $this->empresa);
        $this->actingAs($operador)->getJson('/api/app/pagos')->assertOk()->assertJsonCount(1, 'data');
        $this->actingAs($operador)->getJson("/api/app/pagos/{$pago}/comprobante")->assertOk();
        $this->actingAs($operador)->postJson("/api/app/pagos/{$pago}/aprobar")
            ->assertOk()->assertJsonPath('data.estado', 'aprobado')->assertJsonPath('data.pedido.estado', 'confirmado');

        $this->actingAs($operador)->postJson("/api/app/pagos/{$pago}/aprobar")->assertStatus(409);
    }

    public function test_transferencia_rechazada_exige_motivo_y_notifica(): void
    {
        $pedido = $this->pedidoCreado('transferencia');
        $archivo = UploadedFile::fake()->createWithContent('comprobante.png', base64_decode(self::PNG));
        $pago = $this->actingAs($this->cliente)
            ->postJson("/api/cliente/pedidos/{$pedido->uuid}/pago/comprobante", ['comprobante' => $archivo])
            ->json('data.uuid');
        $operador = $this->personal(Rol::Operador, $this->empresa);

        $this->actingAs($operador)->postJson("/api/app/pagos/{$pago}/rechazar")->assertUnprocessable();
        $this->actingAs($operador)->postJson("/api/app/pagos/{$pago}/rechazar", ['motivo' => 'Monto no coincide'])
            ->assertOk()->assertJsonPath('data.estado', 'rechazado')->assertJsonPath('data.motivo_rechazo', 'Monto no coincide');

        $this->assertSame('pendiente', $pedido->fresh()?->estado->value);
        Notification::assertSentTo($this->cliente, PagoRechazadoNotification::class);
    }

    public function test_cancelar_con_transferencia_en_revision_verifica_antes_de_reembolsar(): void
    {
        $pedido = $this->pedidoCreado('transferencia');
        $archivo = UploadedFile::fake()->createWithContent('comprobante.png', base64_decode(self::PNG));
        $pago = $this->actingAs($this->cliente)
            ->postJson("/api/cliente/pedidos/{$pedido->uuid}/pago/comprobante", ['comprobante' => $archivo])
            ->json('data.uuid');

        // El cliente cancela: el comprobante sigue en revisión (no se da por rechazado).
        $this->actingAs($this->cliente)->postJson("/api/cliente/pedidos/{$pedido->uuid}/cancelar")
            ->assertOk()->assertJsonPath('data.estado', 'cancelado')->assertJsonPath('data.pago.estado', 'en_revision');
        Notification::assertSentTo($this->cliente, EstadoPedidoNotification::class,
            fn (EstadoPedidoNotification $n): bool => $n->pago === EstadoPago::EnRevision);
        Notification::assertNotSentTo($this->cliente, PagoRechazadoNotification::class);

        // Operador verifica: el dinero llegó → por reembolsar; el pedido sigue cancelado.
        $operador = $this->personal(Rol::Operador, $this->empresa);
        $this->actingAs($operador)->postJson("/api/app/pagos/{$pago}/aprobar")
            ->assertOk()->assertJsonPath('data.estado', 'por_reembolsar')->assertJsonPath('data.pedido.estado', 'cancelado');
        $this->actingAs($operador)->postJson("/api/app/pagos/{$pago}/reembolsar")->assertForbidden();

        // Supervisor (`pagos.reembolsar`) confirma la devolución.
        $supervisor = $this->personal(Rol::Supervisor, $this->empresa);
        $this->actingAs($supervisor)->getJson('/api/app/pagos?estado=por_reembolsar')->assertOk()->assertJsonCount(1, 'data');
        $this->actingAs($supervisor)->postJson("/api/app/pagos/{$pago}/reembolsar", ['motivo' => 'Transferencia de vuelta N.º 123'])
            ->assertOk()->assertJsonPath('data.estado', 'reembolsado');
        Notification::assertSentTo($this->cliente, PagoReembolsadoNotification::class);

        $otro = $this->personal(Rol::Supervisor, Empresa::factory()->create());
        $this->actingAs($otro)->postJson("/api/app/pagos/{$pago}/reembolsar")->assertNotFound();
    }

    public function test_comprobante_con_formato_no_permitido_responde_422(): void
    {
        $pedido = $this->pedidoCreado('transferencia');

        $this->actingAs($this->cliente)->postJson("/api/cliente/pedidos/{$pedido->uuid}/pago/comprobante", [
            'comprobante' => UploadedFile::fake()->createWithContent('comprobante.txt', 'texto plano'),
        ])->assertUnprocessable()->assertJsonValidationErrors('comprobante');
    }

    public function test_el_cliente_no_verifica_pagos_y_otra_empresa_no_los_ve(): void
    {
        $pedido = $this->pedidoCreado('transferencia');
        $archivo = UploadedFile::fake()->createWithContent('comprobante.png', base64_decode(self::PNG));
        $pago = $this->actingAs($this->cliente)
            ->postJson("/api/cliente/pedidos/{$pedido->uuid}/pago/comprobante", ['comprobante' => $archivo])
            ->json('data.uuid');

        $this->actingAs($this->cliente)->postJson("/api/app/pagos/{$pago}/aprobar")->assertForbidden();

        $otro = $this->personal(Rol::Operador, Empresa::factory()->create());
        $this->actingAs($otro)->getJson('/api/app/pagos')->assertOk()->assertJsonCount(0, 'data');
        $this->actingAs($otro)->postJson("/api/app/pagos/{$pago}/aprobar")->assertNotFound();
        $this->actingAs($otro)->getJson("/api/app/pagos/{$pago}/comprobante")->assertNotFound();
    }
}
