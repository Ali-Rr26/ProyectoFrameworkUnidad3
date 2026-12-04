<?php

namespace Tests\Feature\Catalogo;

use App\Enums\Rol;
use App\Models\AuditLog;
use App\Models\BloqueoMesa;
use App\Models\Categoria;
use App\Models\Empresa;
use App\Models\Mesa;
use App\Models\Producto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Disponibilidad del día y bloqueos de mesas (Supervisor, spec §4.9.2 punto 5). */
class DisponibilidadTest extends TestCase
{
    use RefreshDatabase;

    private Empresa $empresa;

    private Producto $producto;

    private Mesa $mesa;

    protected function setUp(): void
    {
        parent::setUp();
        $this->empresa = Empresa::factory()->create();
        $this->producto = Producto::factory()->for(Categoria::factory()->for($this->empresa))->conStock(5)->create();
        $this->mesa = Mesa::factory()->for($this->empresa)->create();
    }

    public function test_supervisor_marca_agotado_y_ajusta_stock_con_auditoria(): void
    {
        $supervisor = $this->personal(Rol::Supervisor, $this->empresa);

        $this->actingAs($supervisor)->patchJson("/api/app/productos/{$this->producto->uuid}/disponibilidad", ['disponible' => false])
            ->assertOk()->assertJsonPath('data.disponible', false)->assertJsonPath('data.agotado', true);
        $this->actingAs($supervisor)->patchJson("/api/app/productos/{$this->producto->uuid}/disponibilidad", ['disponible' => true, 'stock' => 0])
            ->assertOk()->assertJsonPath('data.stock', 0)->assertJsonPath('data.agotado', true);

        $this->assertSame(2, AuditLog::query()->where('accion', 'disponibilidad_ajustada')->count());
    }

    public function test_operador_no_gestiona_disponibilidad_y_el_supervisor_no_edita_precios(): void
    {
        $operador = $this->personal(Rol::Operador, $this->empresa);
        $supervisor = $this->personal(Rol::Supervisor, $this->empresa);

        $this->actingAs($operador)->patchJson("/api/app/productos/{$this->producto->uuid}/disponibilidad", ['disponible' => false])->assertForbidden();
        $this->actingAs($supervisor)->patchJson("/api/app/productos/{$this->producto->uuid}", ['precio' => '9.99'])->assertForbidden();
    }

    public function test_disponibilidad_valida_datos(): void
    {
        $this->actingAs($this->personal(Rol::Supervisor, $this->empresa))
            ->patchJson("/api/app/productos/{$this->producto->uuid}/disponibilidad", ['stock' => -3])
            ->assertStatus(422)->assertJsonValidationErrors('stock');
    }

    public function test_supervisor_bloquea_lista_y_desbloquea_una_mesa(): void
    {
        $supervisor = $this->personal(Rol::Supervisor, $this->empresa);

        $uuid = $this->actingAs($supervisor)->postJson("/api/app/mesas/{$this->mesa->uuid}/bloqueos", [
            'inicio' => now()->addDay()->setTime(10, 0)->toIso8601String(),
            'fin' => now()->addDay()->setTime(12, 0)->toIso8601String(),
            'motivo' => 'Mesa dañada',
        ])->assertCreated()->assertJsonPath('data.mesa.numero', $this->mesa->numero)->json('data.uuid');

        $bloqueo = BloqueoMesa::query()->where('uuid', $uuid)->sole();
        $this->assertSame(120, $bloqueo->periodo->minutos());

        $this->actingAs($supervisor)->getJson("/api/app/mesas/{$this->mesa->uuid}/bloqueos")->assertOk()->assertJsonCount(1, 'data');
        $this->actingAs($supervisor)->deleteJson("/api/app/bloqueos/{$uuid}")->assertNoContent();
        $this->assertDatabaseCount('bloqueos_mesa', 0);
    }

    public function test_bloqueo_valida_franja_y_aisla_empresas(): void
    {
        $supervisor = $this->personal(Rol::Supervisor, $this->empresa);
        $mesaB = Mesa::factory()->for(Empresa::factory())->create();
        $datos = ['inicio' => '2026-12-10T12:00:00-05:00', 'fin' => '2026-12-10T10:00:00-05:00', 'motivo' => 'Evento'];

        $this->actingAs($supervisor)->postJson("/api/app/mesas/{$this->mesa->uuid}/bloqueos", $datos)
            ->assertStatus(422)->assertJsonValidationErrors('fin');
        $this->actingAs($supervisor)->postJson("/api/app/mesas/{$mesaB->uuid}/bloqueos", [...$datos, 'fin' => '2026-12-10T14:00:00-05:00'])
            ->assertNotFound();
        $this->actingAs($supervisor)->getJson("/api/app/mesas/{$mesaB->uuid}/bloqueos")->assertNotFound();
    }

    public function test_producto_de_otra_empresa_responde_404(): void
    {
        $ajeno = Producto::factory()->create();

        $this->actingAs($this->personal(Rol::Supervisor, $this->empresa))
            ->patchJson("/api/app/productos/{$ajeno->uuid}/disponibilidad", ['disponible' => false])
            ->assertNotFound();
        $this->assertTrue($ajeno->fresh()->disponible);
    }
}
