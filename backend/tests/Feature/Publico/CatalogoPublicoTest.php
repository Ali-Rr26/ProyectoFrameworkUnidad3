<?php

namespace Tests\Feature\Publico;

use App\Models\Categoria;
use App\Models\Empresa;
use App\Models\Producto;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Endpoints del Visitante por `slug` (spec §1.8): sin sesión y aislados por empresa. */
class CatalogoPublicoTest extends TestCase
{
    use RefreshDatabase;

    public function test_lista_solo_empresas_activas_sin_datos_administrativos(): void
    {
        $activa = Empresa::factory()->create(['nombre' => 'Café Uno']);
        Empresa::factory()->suspendida()->create(['nombre' => 'Café Dos']);

        $this->getJson('/api/public/empresas')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', $activa->slug)
            ->assertJsonMissingPath('data.0.ruc')
            ->assertJsonMissingPath('data.0.email');
    }

    public function test_detalle_incluye_el_estado_de_atencion(): void
    {
        $empresa = Empresa::factory()->conHorario()->create();
        $this->travelTo(CarbonImmutable::parse('2026-12-07 18:40', 'America/Guayaquil'));

        $this->getJson("/api/public/empresas/{$empresa->slug}")
            ->assertOk()
            ->assertJsonPath('data.horario.abierto', true)
            ->assertJsonPath('data.horario.acepta_pedidos', false)
            ->assertJsonPath('data.horario.cierra_a', '2026-12-07T19:00:00-05:00');

        $this->getJson("/api/public/empresas/{$empresa->slug}/horario")
            ->assertOk()->assertJsonCount(7, 'data.semana')->assertJsonPath('data.estado.abierto', true);
    }

    public function test_catalogo_solo_muestra_categorias_activas_de_la_empresa_del_slug(): void
    {
        $a = Empresa::factory()->create();
        $activa = Categoria::factory()->for($a)->create(['slug' => 'postres']);
        $oculta = Categoria::factory()->for($a)->inactiva()->create();
        $visible = Producto::factory()->for($activa)->create();
        $agotado = Producto::factory()->for($activa)->agotado()->create();
        Producto::factory()->for($oculta)->create();
        Producto::factory()->for(Categoria::factory()->for(Empresa::factory()))->create();

        $this->getJson("/api/public/empresas/{$a->slug}/categorias")
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.productos_count', 2);

        $this->getJson("/api/public/empresas/{$a->slug}/productos?categoria=postres")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonFragment(['uuid' => $visible->uuid, 'agotado' => false])
            ->assertJsonFragment(['uuid' => $agotado->uuid, 'agotado' => true]);
    }

    public function test_empresa_suspendida_o_inexistente_responde_404(): void
    {
        $suspendida = Empresa::factory()->suspendida()->create();

        $this->getJson("/api/public/empresas/{$suspendida->slug}/productos")->assertNotFound();
        $this->getJson('/api/public/empresas/no-existe/categorias')->assertNotFound()->assertJsonPath('code', 'NO_ENCONTRADO');
    }

    public function test_imagen_de_producto_de_otra_empresa_o_sin_imagen_responde_404(): void
    {
        $a = Empresa::factory()->create();
        $productoB = Producto::factory()->create(['imagen_path' => 'empresas/1/productos/x.png']);
        $sinImagen = Producto::factory()->for(Categoria::factory()->for($a))->create();

        $this->getJson("/api/public/empresas/{$a->slug}/productos/{$productoB->uuid}/imagen")->assertNotFound();
        $this->getJson("/api/public/empresas/{$a->slug}/productos/{$sinImagen->uuid}/imagen")->assertNotFound();
    }
}
