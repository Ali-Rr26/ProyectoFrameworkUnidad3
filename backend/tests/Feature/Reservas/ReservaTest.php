<?php

namespace Tests\Feature\Reservas;

use App\Enums\Rol;
use App\Models\Empresa;
use App\Models\Mesa;
use App\Models\Reserva;
use App\Models\ReservaMesa;
use App\Models\User;
use App\Notifications\EstadoReservaNotification;
use App\Notifications\ReservaPorAprobarNotification;
use App\Support\Franja;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** Reservas de mesa (spec §1.3 «Reserva», §1.4, §4.9.5). */
class ReservaTest extends TestCase
{
    use RefreshDatabase;

    private Empresa $empresa;

    private User $cliente;

    /** @var array<int, Mesa> número → mesa */
    private array $mesas = [];

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->travelTo(CarbonImmutable::parse('2026-12-07 10:00', 'America/Guayaquil'));
        $this->empresa = Empresa::factory()->conHorario()->create();
        foreach ([1 => 2, 2 => 4, 3 => 6] as $numero => $capacidad) {
            $this->mesas[$numero] = Mesa::factory()->for($this->empresa)->create(['numero' => $numero, 'capacidad' => $capacidad]);
        }
        $this->cliente = User::factory()->create();
    }

    private function reservar(string $hora, int $personas, ?string $clave = null, ?User $cliente = null): TestResponse
    {
        return $this->actingAs($cliente ?? $this->cliente)
            ->withHeader('Idempotency-Key', $clave ?? (string) Str::uuid())
            ->postJson("/api/cliente/empresas/{$this->empresa->slug}/reservas", [
                'inicio' => "2026-12-07T{$hora}:00-05:00", 'personas' => $personas,
            ]);
    }

    private function url(string $uuid, string $accion): string
    {
        return "/api/app/reservas/{$uuid}/{$accion}";
    }

    public function test_confirma_con_la_mesa_mas_chica_y_es_idempotente(): void
    {
        $clave = (string) Str::uuid();
        $uuid = $this->reservar('15:00', 3, $clave)->assertCreated()
            ->assertJsonPath('data.estado', 'confirmada')
            ->assertJsonPath('data.mesas.0.numero', 2)
            ->assertJsonPath('data.fin', '2026-12-07T21:30:00+00:00')
            ->json('data.uuid');

        $this->reservar('15:00', 3, $clave)->assertOk()->assertJsonPath('data.uuid', $uuid);
        $this->assertSame(1, Reserva::query()->count());
        Notification::assertSentTo($this->cliente, EstadoReservaNotification::class);
    }

    public function test_sin_mesa_libre_responde_409_y_no_deja_rastro(): void
    {
        $this->reservar('15:00', 4)->assertCreated()->assertJsonPath('data.mesas.0.numero', 2);
        $this->reservar('15:30', 4)->assertCreated()->assertJsonPath('data.mesas.0.numero', 3);
        $this->reservar('16:00', 4)->assertStatus(409)->assertJsonPath('code', 'SIN_DISPONIBILIDAD');

        $this->assertSame(2, Reserva::query()->count());
        $this->reservar('17:00', 4)->assertCreated(); // ya no se solapa con la de 15:00
    }

    public function test_la_base_impide_dos_asignaciones_activas_solapadas(): void
    {
        $uuid = $this->reservar('15:00', 2)->json('data.uuid');
        $reserva = Reserva::query()->where('uuid', $uuid)->firstOrFail();
        $otra = (new Reserva)->forceFill([...$reserva->only(['user_id', 'personas', 'inicio', 'fin', 'empresa_id']),
            'codigo' => 'R-OTRA01', 'estado' => 'confirmada', 'idempotency_key' => (string) Str::uuid()]);
        $otra->save();

        try {
            ReservaMesa::query()->create([ // misma mesa (1), franja solapada
                'empresa_id' => $this->empresa->id, 'reserva_id' => $otra->id, 'mesa_id' => $this->mesas[1]->id,
                'periodo' => new Franja($reserva->inicio->addMinutes(30), $reserva->fin->addMinutes(30)),
            ]);
            $this->fail('La restricción EXCLUDE debió rechazar la asignación.');
        } catch (QueryException $e) {
            $this->assertSame('23P01', $e->getCode());
        }
    }

    public function test_fuera_de_horario_o_en_el_pasado_se_rechaza(): void
    {
        $this->reservar('18:00', 2)->assertForbidden()->assertJsonPath('code', 'FUERA_DE_HORARIO'); // termina 19:30
        $this->reservar('09:00', 2)->assertUnprocessable()->assertJsonValidationErrors('inicio');
    }

    public function test_grupo_grande_queda_pendiente_y_el_supervisor_lo_aprueba_con_mesas(): void
    {
        $supervisor = $this->personal(Rol::Supervisor, $this->empresa);
        $uuid = $this->reservar('15:00', 9)->assertCreated()
            ->assertJsonPath('data.estado', 'pendiente')->assertJsonCount(0, 'data.mesas')->json('data.uuid');
        Notification::assertSentTo($supervisor, ReservaPorAprobarNotification::class);

        $operador = $this->personal(Rol::Operador, $this->empresa);
        $this->actingAs($operador)->postJson($this->url($uuid, 'aprobar'), ['mesas' => [$this->mesas[3]->uuid]])->assertForbidden();
        $this->actingAs($supervisor)->postJson($this->url($uuid, 'aprobar'), ['mesas' => [$this->mesas[3]->uuid]])
            ->assertStatus(409); // 6 lugares < 9
        $this->actingAs($supervisor)->postJson($this->url($uuid, 'aprobar'), ['mesas' => [$this->mesas[2]->uuid, $this->mesas[3]->uuid]])
            ->assertOk()->assertJsonPath('data.estado', 'confirmada')->assertJsonCount(2, 'data.mesas');
    }

    public function test_al_aprobar_solo_se_ofrecen_las_mesas_libres_en_la_franja(): void
    {
        $supervisor = $this->personal(Rol::Supervisor, $this->empresa);
        $this->reservar('15:00', 4)->assertCreated()->assertJsonPath('data.mesas.0.numero', 2); // ocupa la 2
        $this->reservar('12:00', 6)->assertCreated()->assertJsonPath('data.mesas.0.numero', 3); // la 3, otra franja
        Mesa::factory()->for($this->empresa)->create(['numero' => 4, 'capacidad' => 8, 'activa' => false]);
        $bloqueada = Mesa::factory()->for($this->empresa)->create(['numero' => 5, 'capacidad' => 8]);
        Mesa::factory()->for(Empresa::factory()->create())->create(['numero' => 6, 'capacidad' => 8]);
        $this->actingAs($supervisor)->postJson("/api/app/mesas/{$bloqueada->uuid}/bloqueos", [
            'inicio' => '2026-12-07T15:30:00-05:00', 'fin' => '2026-12-07T16:00:00-05:00', 'motivo' => 'Mantenimiento',
        ])->assertCreated();
        $uuid = $this->reservar('15:00', 9)->assertJsonPath('data.estado', 'pendiente')->json('data.uuid');

        $numeros = $this->actingAs($supervisor)->getJson($this->url($uuid, 'mesas-disponibles'))
            ->assertOk()->json('data.*.numero');

        $this->assertSame([1, 3], $numeros);
    }

    public function test_mesas_disponibles_respeta_permisos_y_empresa(): void
    {
        $uuid = $this->reservar('15:00', 9)->json('data.uuid');

        $this->actingAs($this->personal(Rol::Operador, $this->empresa))
            ->getJson($this->url($uuid, 'mesas-disponibles'))->assertForbidden();
        $this->actingAs($this->personal(Rol::Supervisor, Empresa::factory()->create()))
            ->getJson($this->url($uuid, 'mesas-disponibles'))->assertNotFound();
    }

    public function test_rechazo_exige_motivo(): void
    {
        $uuid = $this->reservar('15:00', 9)->json('data.uuid');
        $supervisor = $this->personal(Rol::Supervisor, $this->empresa);

        $this->actingAs($supervisor)->postJson($this->url($uuid, 'rechazar'))->assertUnprocessable()->assertJsonValidationErrors('motivo');
        $this->actingAs($supervisor)->postJson($this->url($uuid, 'rechazar'), ['motivo' => 'Sin espacio para el grupo'])
            ->assertOk()->assertJsonPath('data.estado', 'rechazada');
    }

    public function test_el_cliente_cancela_hasta_dos_horas_antes(): void
    {
        $lejana = $this->reservar('15:00', 2)->json('data.uuid');
        $cercana = $this->reservar('11:30', 2)->json('data.uuid');

        $this->actingAs($this->cliente)->postJson("/api/cliente/reservas/{$lejana}/cancelar")
            ->assertOk()->assertJsonPath('data.estado', 'cancelada')->assertJsonPath('data.mesas.0.activa', false);
        $this->actingAs($this->cliente)->postJson("/api/cliente/reservas/{$cercana}/cancelar")
            ->assertStatus(409)->assertJsonPath('code', 'OPERACION_NO_PERMITIDA');

        $this->actingAs($this->personal(Rol::Operador, $this->empresa))->postJson($this->url($cercana, 'cancelar'), ['motivo' => 'Pedido del cliente por teléfono'])
            ->assertOk()->assertJsonPath('data.estado', 'cancelada');
    }

    public function test_checkin_y_completar_liberan_la_mesa(): void
    {
        $uuid = $this->reservar('10:30', 6)->json('data.uuid'); // única mesa de 6
        $operador = $this->personal(Rol::Operador, $this->empresa);

        $this->actingAs($operador)->postJson($this->url($uuid, 'completar'))->assertStatus(409);
        $this->actingAs($operador)->postJson($this->url($uuid, 'checkin'))->assertOk()->assertJsonPath('data.estado', 'en_curso');
        $this->reservar('11:00', 6)->assertStatus(409);

        $this->actingAs($operador)->postJson($this->url($uuid, 'completar'))->assertOk()->assertJsonPath('data.estado', 'completada');
        $this->reservar('11:00', 6)->assertCreated()->assertJsonPath('data.mesas.0.numero', 3);
    }

    public function test_sin_checkin_pasa_a_no_asistio_a_los_15_minutos(): void
    {
        $uuid = $this->reservar('10:30', 2)->json('data.uuid');
        $pendiente = $this->reservar('11:00', 9)->json('data.uuid');

        $this->travelTo(CarbonImmutable::parse('2026-12-07 11:00', 'America/Guayaquil'));
        $this->artisan('reservas:cerrar-vencidas')->assertSuccessful();

        $this->assertSame('no_asistio', Reserva::query()->where('uuid', $uuid)->value('estado')->value);
        $this->assertSame('rechazada', Reserva::query()->where('uuid', $pendiente)->value('estado')->value);
        Notification::assertSentTo($this->cliente, EstadoReservaNotification::class,
            fn (EstadoReservaNotification $n): bool => $n->estado->value === 'no_asistio');
    }

    public function test_aislamiento_entre_empresas_y_clientes(): void
    {
        $uuid = $this->reservar('15:00', 2)->json('data.uuid');

        $this->actingAs($this->personal(Rol::Operador, Empresa::factory()->create()))->getJson("/api/app/reservas/{$uuid}")->assertNotFound();
        $this->actingAs($this->personal(Rol::Operador, Empresa::factory()->create()))->postJson($this->url($uuid, 'checkin'))->assertNotFound();
        $this->actingAs(User::factory()->create())->getJson("/api/cliente/reservas/{$uuid}")->assertNotFound();
        $this->actingAs($this->personal(Rol::Operador, $this->empresa))->getJson('/api/app/reservas?fecha=2026-12-07')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.cliente.email', $this->cliente->email);
    }

    public function test_disponibilidad_por_franjas(): void
    {
        $this->reservar('15:00', 6)->assertCreated();

        $franjas = collect($this->getJson("/api/public/empresas/{$this->empresa->slug}/disponibilidad?fecha=2026-12-07&personas=6")
            ->assertOk()->json('data'))->keyBy('inicio');

        $this->assertFalse($franjas['2026-12-07T15:00:00-05:00']['disponible']);
        $this->assertTrue($franjas['2026-12-07T12:00:00-05:00']['disponible']);
        $this->assertArrayNotHasKey('2026-12-07T18:00:00-05:00', $franjas->all()); // terminaría 19:30
        $this->assertArrayNotHasKey('2026-12-07T09:30:00-05:00', $franjas->all()); // ya pasó
    }
}
