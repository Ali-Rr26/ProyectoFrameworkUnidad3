<?php

namespace Tests\Feature\Reportes;

use App\Enums\EstadoPedido;
use App\Enums\Rol;
use App\Models\AuditLog;
use App\Models\Empresa;
use App\Models\Pedido;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Reportes por rol, CSV y auditoría (spec §4.9.3, §4.9.5); sin fuga entre empresas. */
class ReporteTest extends TestCase
{
    use RefreshDatabase;

    private Empresa $a;

    private Empresa $b;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-12-07 12:00', 'America/Guayaquil'));
        $this->a = Empresa::factory()->create();
        $this->b = Empresa::factory()->create();

        Pedido::factory()->for($this->a)->create(['estado' => EstadoPedido::Confirmado, 'subtotal' => '10.00', 'total' => '10.00']);
        Pedido::factory()->for($this->a)->create(['estado' => EstadoPedido::Pendiente]);
        Pedido::factory()->for($this->b)->create(['estado' => EstadoPedido::Entregado, 'subtotal' => '99.00', 'total' => '99.00']);

        foreach ([[$this->a, 'pedido_estado_cambiado'], [$this->a, 'usuario_creado'], [$this->b, 'pedido_estado_cambiado']] as [$empresa, $accion]) {
            AuditLog::query()->create(['empresa_id' => $empresa->id, 'accion' => $accion]);
        }
    }

    public function test_supervisor_ve_el_dia_pero_no_los_historicos(): void
    {
        $supervisor = $this->personal(Rol::Supervisor, $this->a);

        $this->actingAs($supervisor)->getJson('/api/app/reportes/hoy')->assertOk()
            ->assertJsonPath('data.ventas.pedidos', 1)
            ->assertJsonPath('data.ventas.total', '10.00');
        $this->actingAs($supervisor)->getJson('/api/app/reportes/ventas')->assertForbidden();
        $this->actingAs($this->personal(Rol::Operador, $this->a))->getJson('/api/app/reportes/hoy')->assertForbidden();
    }

    public function test_administrador_ve_solo_las_ventas_de_su_empresa(): void
    {
        $this->actingAs($this->personal(Rol::Administrador, $this->a))->getJson('/api/app/reportes/ventas')->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.fecha', '2026-12-07')
            ->assertJsonPath('data.0.pedidos', 1)
            ->assertJsonPath('data.0.total', '10.00');
    }

    public function test_exporta_csv_con_bom_y_encabezados(): void
    {
        $respuesta = $this->actingAs($this->personal(Rol::Administrador, $this->a))
            ->get('/api/app/reportes/ventas?formato=csv')->assertOk();

        $this->assertStringContainsString('text/csv', (string) $respuesta->headers->get('Content-Type'));
        $this->assertStringStartsWith("\u{FEFF}fecha,pedidos,subtotal,envios,total", $respuesta->streamedContent());
        $this->assertStringNotContainsString('99.00', $respuesta->streamedContent());
    }

    public function test_periodo_invalido_responde_422(): void
    {
        $this->actingAs($this->personal(Rol::Administrador, $this->a))
            ->getJson('/api/app/reportes/ventas?desde=2026-12-10&hasta=2026-12-01')->assertUnprocessable();
    }

    public function test_auditoria_de_operaciones_para_supervisor_y_completa_para_administrador(): void
    {
        $supervisor = $this->actingAs($this->personal(Rol::Supervisor, $this->a))->getJson('/api/app/auditoria')->assertOk();
        $this->assertSame(['pedido_estado_cambiado'], $supervisor->json('data.*.accion'));

        $admin = $this->actingAs($this->personal(Rol::Administrador, $this->a))->getJson('/api/app/auditoria')->assertOk();
        $this->assertContains('usuario_creado', $admin->json('data.*.accion'));
        $this->assertSame(1, collect($admin->json('data.*.accion'))->filter(fn (string $a): bool => $a === 'pedido_estado_cambiado')->count());
    }

    public function test_plataforma_solo_para_superadmin(): void
    {
        $superadmin = User::factory()->superadmin()->create();

        $filas = collect($this->actingAs($superadmin)->getJson('/api/plataforma/reportes/empresas')->assertOk()->json('data'))->keyBy('slug');
        $this->assertSame(1, (int) $filas[$this->a->slug]['pedidos']);
        $this->assertSame(1, (int) $filas[$this->b->slug]['pedidos']);
        $this->actingAs($superadmin)->getJson('/api/plataforma/auditoria?accion=pedido_estado_cambiado')->assertOk()->assertJsonCount(2, 'data');

        $this->actingAs($this->personal(Rol::Administrador, $this->a))->getJson('/api/plataforma/reportes/empresas')->assertForbidden();
    }
}
