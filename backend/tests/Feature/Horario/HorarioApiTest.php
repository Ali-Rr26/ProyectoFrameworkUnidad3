<?php

namespace Tests\Feature\Horario;

use App\Enums\Rol;
use App\Models\AuditLog;
use App\Models\Empresa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Configuración de horario, cierres y parámetros (Administrador, `configuracion.gestionar`). */
class HorarioApiTest extends TestCase
{
    use RefreshDatabase;

    private Empresa $empresa;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->empresa = Empresa::factory()->conHorario()->create();
        $this->admin = $this->personal(Rol::Administrador, $this->empresa);
    }

    public function test_administrador_actualiza_el_horario_y_se_audita(): void
    {
        $this->actingAs($this->admin)->putJson('/api/app/horario', ['dias' => [
            ['dia_semana' => 6, 'apertura' => '09:00', 'cierre' => '14:00', 'activo' => true],
            ['dia_semana' => 7, 'apertura' => '09:00', 'cierre' => '14:00', 'activo' => false],
        ]])->assertOk()->assertJsonCount(7, 'data')->assertJsonPath('data.5.cierre', '14:00')->assertJsonPath('data.6.activo', false);

        $this->assertDatabaseHas(AuditLog::class, ['accion' => 'horario_actualizado', 'empresa_id' => $this->empresa->id]);
    }

    public function test_horario_valida_cierre_posterior_y_dias(): void
    {
        $this->actingAs($this->admin)->putJson('/api/app/horario', ['dias' => [
            ['dia_semana' => 8, 'apertura' => '19:00', 'cierre' => '08:00', 'activo' => true],
        ]])->assertStatus(422)->assertJsonValidationErrors(['dias.0.dia_semana', 'dias.0.cierre']);
    }

    public function test_operador_ve_el_horario_pero_no_lo_cambia(): void
    {
        $operador = $this->personal(Rol::Operador, $this->empresa);

        $this->actingAs($operador)->getJson('/api/app/horario')->assertOk()->assertJsonStructure(['data', 'estado' => ['abierto', 'acepta_pedidos']]);
        $this->actingAs($operador)->putJson('/api/app/horario', ['dias' => []])->assertForbidden();
        $this->actingAs($operador)->patchJson('/api/app/configuracion', ['limite_personas_grupo' => 8])->assertForbidden();
    }

    public function test_cierres_especiales_crear_listar_eliminar_y_aislamiento(): void
    {
        $fecha = now()->addDays(10)->toDateString();

        $uuid = $this->actingAs($this->admin)->postJson('/api/app/cierres-especiales', ['fecha' => $fecha, 'motivo' => 'Feriado local'])
            ->assertCreated()->json('data.uuid');
        $this->actingAs($this->admin)->postJson('/api/app/cierres-especiales', ['fecha' => $fecha, 'motivo' => 'Repetido'])
            ->assertStatus(422)->assertJsonValidationErrors('fecha');
        $this->actingAs($this->admin)->getJson('/api/app/cierres-especiales')->assertOk()->assertJsonCount(1, 'data');

        $ajeno = Empresa::factory()->create()->cierresEspeciales()->create(['fecha' => $fecha, 'motivo' => 'Otro']);
        $this->actingAs($this->admin)->deleteJson("/api/app/cierres-especiales/{$ajeno->uuid}")->assertNotFound();

        $this->actingAs($this->admin)->deleteJson("/api/app/cierres-especiales/{$uuid}")->assertNoContent();
    }

    public function test_configuracion_se_actualiza_y_audita(): void
    {
        $this->actingAs($this->admin)->getJson('/api/app/configuracion')->assertOk()->assertJsonPath('data.limite_personas_grupo', 6);

        $this->actingAs($this->admin)->patchJson('/api/app/configuracion', ['limite_personas_grupo' => 8, 'corte_pedidos_minutos' => 45])
            ->assertOk()->assertJsonPath('data.limite_personas_grupo', 8)->assertJsonPath('data.corte_pedidos_minutos', 45);
        $this->actingAs($this->admin)->patchJson('/api/app/configuracion', ['minutos_sin_pago' => 0])
            ->assertStatus(422)->assertJsonValidationErrors('minutos_sin_pago');

        $this->assertDatabaseHas(AuditLog::class, ['accion' => 'configuracion_actualizada']);
    }
}
