<?php

namespace Tests\Feature\Multiempresa;

use App\Enums\Rol;
use App\Models\Empresa;
use App\Models\HorarioAtencion;
use App\Support\EmpresaActual;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** ResolveEmpresa, EmpresaScope y BelongsToEmpresa (spec §1.8, reglas/05). */
class AislamientoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['api', 'empresa'])->get('/api/public/empresas/{empresa:slug}/prueba', fn (Empresa $empresa) => [
            'empresa' => app(EmpresaActual::class)->get()?->slug,
            'horarios' => HorarioAtencion::query()->count(),
        ]);
        Route::middleware(['api', 'auth:sanctum', 'empresa'])->post('/api/app/prueba', fn () => [
            'empresa' => app(EmpresaActual::class)->get()?->slug,
            'horarios' => HorarioAtencion::query()->count(),
            'creado' => HorarioAtencion::query()->create(['dia_semana' => 1, 'apertura' => '08:00', 'cierre' => '10:00'])->empresa_id,
        ]);
    }

    private function empresaConHorario(): Empresa
    {
        $empresa = Empresa::factory()->create();
        $empresa->horarios()->createMany(array_map(fn (int $d) => ['dia_semana' => $d, 'apertura' => '08:00', 'cierre' => '19:00'], [2, 3]));

        return $empresa;
    }

    public function test_slug_resuelve_la_empresa_y_el_scope_filtra_sus_datos(): void
    {
        $a = $this->empresaConHorario();
        $this->empresaConHorario();

        $this->getJson("/api/public/empresas/{$a->slug}/prueba")
            ->assertOk()->assertExactJson(['empresa' => $a->slug, 'horarios' => 2]);
    }

    public function test_slug_inexistente_o_empresa_suspendida_responde_404(): void
    {
        $this->getJson('/api/public/empresas/no-existe/prueba')->assertNotFound()->assertJsonPath('code', 'NO_ENCONTRADO');

        $suspendida = Empresa::factory()->suspendida()->create();
        $this->getJson("/api/public/empresas/{$suspendida->slug}/prueba")->assertNotFound();
    }

    public function test_personal_opera_solo_en_su_empresa_aunque_envie_la_de_otra(): void
    {
        $a = $this->empresaConHorario();
        $b = $this->empresaConHorario();
        $operadorA = $this->personal(Rol::Operador, $a);

        $this->actingAs($operadorA)
            ->postJson('/api/app/prueba?empresa_id='.$b->id, ['empresa_id' => $b->id, 'empresa' => $b->slug])
            ->assertOk()
            ->assertJsonPath('empresa', $a->slug)
            ->assertJsonPath('horarios', 2)
            ->assertJsonPath('creado', $a->id);

        $this->assertSame(2, $b->horarios()->count());
    }

    public function test_la_empresa_actual_no_sobrevive_a_la_peticion(): void
    {
        $a = $this->empresaConHorario();
        $this->empresaConHorario();

        $this->getJson("/api/public/empresas/{$a->slug}/prueba")->assertOk();

        $this->assertFalse(app(EmpresaActual::class)->definida());
        $this->assertSame(4, HorarioAtencion::query()->count());
    }
}
