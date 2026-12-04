<?php

namespace Tests\Feature\Pedidos;

use App\Models\Pedido;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Tarea programada `pedidos:cancelar-vencidos` (spec §1.3, §1.4). */
class CancelarVencidosTest extends TestCase
{
    use PreparaPedidos;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->prepararEscenario();
        Notification::fake();
    }

    public function test_cancela_pendientes_sin_pago_tras_el_tiempo_maximo_y_devuelve_stock(): void
    {
        $vencido = $this->pedidoCreado('tarjeta');
        $this->travel(31)->minutes();
        $reciente = $this->pedidoCreado('tarjeta');

        $this->artisan('pedidos:cancelar-vencidos')->assertSuccessful();

        $this->assertSame('cancelado', $vencido->fresh()?->estado->value);
        $this->assertSame('pendiente', $reciente->fresh()?->estado->value);
        $this->assertSame(8, $this->producto->fresh()?->stock);
        $this->assertDatabaseHas('historial_estados', ['estadoable_id' => $vencido->id, 'a' => 'cancelado', 'user_id' => null]);
    }

    public function test_respeta_comprobantes_en_revision_y_pedidos_pagados(): void
    {
        Storage::fake('local');
        $transferencia = $this->pedidoCreado('transferencia');
        $this->actingAs($this->cliente)->postJson("/api/cliente/pedidos/{$transferencia->uuid}/pago/comprobante", [
            'comprobante' => UploadedFile::fake()->create('c.pdf', 10, 'application/pdf'),
        ])->assertCreated();
        $pagado = $this->pedidoCreado('tarjeta');
        $this->pagarConTarjeta($pagado)->assertOk();

        $this->travel(2)->hours();
        $this->artisan('pedidos:cancelar-vencidos')->assertSuccessful();

        $this->assertSame('pendiente', $transferencia->fresh()?->estado->value);
        $this->assertSame('confirmado', $pagado->fresh()?->estado->value);
    }

    public function test_al_cierre_cancela_todos_los_pendientes_sin_pago(): void
    {
        $pedido = $this->pedidoCreado('efectivo');
        $this->travelTo(CarbonImmutable::parse('2026-12-07 19:01', 'America/Guayaquil'));
        $this->assertTrue($pedido->created_at?->diffInMinutes(now()) > 30);

        $reciente = Pedido::factory()->for($this->empresa)->create(['created_at' => now()->subMinutes(5)]);

        $this->artisan('pedidos:cancelar-vencidos')->assertSuccessful();

        $this->assertSame('cancelado', $pedido->fresh()?->estado->value);
        $this->assertSame('cancelado', $reciente->fresh()?->estado->value);
    }
}
