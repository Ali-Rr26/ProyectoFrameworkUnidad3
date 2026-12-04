<?php

namespace Tests\Feature\Horario;

use App\Exceptions\FueraDeHorarioException;
use App\Models\Empresa;
use App\Services\Horario\HorarioService;
use App\Support\Franja;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Reglas del horario de atención (spec §1.4), incluidos los bordes 18:30 y 19:00. */
class HorarioServiceTest extends TestCase
{
    use RefreshDatabase;

    private const ZONA = 'America/Guayaquil';

    private Empresa $empresa;

    private HorarioService $horario;

    protected function setUp(): void
    {
        parent::setUp();
        $this->empresa = Empresa::factory()->conHorario()->create();
        $this->horario = app(HorarioService::class);
    }

    private function hora(string $fechaHora): CarbonImmutable
    {
        return CarbonImmutable::parse($fechaHora, self::ZONA);
    }

    public function test_pedidos_se_aceptan_desde_la_apertura_hasta_antes_del_corte_de_las_18_30(): void
    {
        $this->assertFalse($this->horario->aceptaPedidos($this->empresa, $this->hora('2026-12-07 07:59:59')));
        $this->assertTrue($this->horario->aceptaPedidos($this->empresa, $this->hora('2026-12-07 08:00')));
        $this->assertTrue($this->horario->aceptaPedidos($this->empresa, $this->hora('2026-12-07 18:29:59')));
        $this->assertFalse($this->horario->aceptaPedidos($this->empresa, $this->hora('2026-12-07 18:30')));
    }

    public function test_abierto_hasta_antes_de_las_19_00(): void
    {
        $this->assertTrue($this->horario->estaAbierto($this->empresa, $this->hora('2026-12-07 18:59:59')));
        $this->assertFalse($this->horario->estaAbierto($this->empresa, $this->hora('2026-12-07 19:00')));
    }

    public function test_la_hora_se_evalua_en_la_zona_de_la_empresa(): void
    {
        // 23:00 UTC = 18:00 en Guayaquil: abierto.
        $this->assertTrue($this->horario->aceptaPedidos($this->empresa, CarbonImmutable::parse('2026-12-07 23:00', 'UTC')));
    }

    public function test_el_corte_es_configurable_por_empresa(): void
    {
        $this->empresa->configuracion()->update(['corte_pedidos_minutos' => 60]);

        $this->assertFalse($this->horario->aceptaPedidos($this->empresa, $this->hora('2026-12-07 18:00')));
    }

    public function test_cierre_especial_y_dia_inactivo_cierran_todo_el_dia(): void
    {
        $this->empresa->cierresEspeciales()->create(['fecha' => '2026-12-25', 'motivo' => 'Navidad']);
        $this->empresa->horarios()->where('dia_semana', 7)->update(['activo' => false]);

        $this->assertFalse($this->horario->estaAbierto($this->empresa, $this->hora('2026-12-25 10:00')));
        $this->assertFalse($this->horario->estaAbierto($this->empresa, $this->hora('2026-12-13 10:00'))); // domingo
    }

    public function test_proxima_apertura_salta_cierres_y_dias_inactivos(): void
    {
        $this->empresa->horarios()->where('dia_semana', 7)->update(['activo' => false]);
        $this->empresa->cierresEspeciales()->create(['fecha' => '2026-12-14', 'motivo' => 'Inventario']);

        // Sábado 19:30 → domingo inactivo → lunes 14 cerrado → martes 15 a las 08:00.
        $proxima = $this->horario->proximaApertura($this->empresa, $this->hora('2026-12-12 19:30'));

        $this->assertSame('2026-12-15T08:00:00-05:00', $proxima?->toIso8601String());
        $this->assertSame('2026-12-07T08:00:00-05:00', $this->horario->proximaApertura($this->empresa, $this->hora('2026-12-07 06:00'))?->toIso8601String());
    }

    public function test_fuera_de_horario_lanza_403_con_la_proxima_apertura(): void
    {
        try {
            $this->horario->asegurarAceptaPedidos($this->empresa, $this->hora('2026-12-07 18:45'));
            $this->fail('Debía lanzar FueraDeHorarioException.');
        } catch (FueraDeHorarioException $e) {
            $this->assertSame(403, $e->status());
            $this->assertStringContainsString('08:00', $e->getMessage());
        }
    }

    public function test_franja_de_reserva_debe_terminar_a_mas_tardar_a_las_19_00(): void
    {
        $valida = new Franja($this->hora('2026-12-07 17:30'), $this->hora('2026-12-07 19:00'));
        $tarde = new Franja($this->hora('2026-12-07 17:31'), $this->hora('2026-12-07 19:01'));
        $temprano = new Franja($this->hora('2026-12-07 07:30'), $this->hora('2026-12-07 09:00'));

        $this->assertTrue($this->horario->franjaValida($this->empresa, $valida));
        $this->assertFalse($this->horario->franjaValida($this->empresa, $tarde));
        $this->assertFalse($this->horario->franjaValida($this->empresa, $temprano));
    }

    public function test_estado_para_el_indicador_abierto_cerrado(): void
    {
        $this->assertSame([
            'abierto' => false,
            'acepta_pedidos' => false,
            'cierra_a' => null,
            'proxima_apertura' => '2026-12-08T08:00:00-05:00',
        ], $this->horario->estado($this->empresa, $this->hora('2026-12-07 20:00')));
    }
}
