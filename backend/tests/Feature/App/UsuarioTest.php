<?php

namespace Tests\Feature\App;

use App\Enums\Rol;
use App\Models\AuditLog;
use App\Models\Empresa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Gestión del personal: permisos, escalada (§4.9.5) y aislamiento entre empresas. */
class UsuarioTest extends TestCase
{
    use RefreshDatabase;

    private Empresa $empresaA;

    private User $adminA;

    protected function setUp(): void
    {
        parent::setUp();
        $this->empresaA = Empresa::factory()->create();
        $this->adminA = $this->personal(Rol::Administrador, $this->empresaA);
    }

    /** @return array<string, string> */
    private function datos(string $rol): array
    {
        return [
            'nombre' => 'Pedro Vera',
            'email' => 'pedro@correo.test',
            'password' => 'secreta123',
            'password_confirmation' => 'secreta123',
            'rol' => $rol,
        ];
    }

    public function test_administrador_crea_operador_en_su_empresa_aunque_envie_otra(): void
    {
        $otra = Empresa::factory()->create();

        $this->actingAs($this->adminA)->postJson('/api/app/usuarios', [...$this->datos('operador'), 'empresa_id' => $otra->id])
            ->assertCreated()
            ->assertJsonPath('data.rol.slug', 'operador');

        $this->assertSame($this->empresaA->id, User::query()->where('email', 'pedro@correo.test')->value('empresa_id'));
        $this->assertDatabaseHas(AuditLog::class, ['accion' => 'usuario_creado', 'empresa_id' => $this->empresaA->id]);
    }

    public function test_administrador_no_puede_crear_roles_iguales_o_superiores_ni_clientes(): void
    {
        foreach (['administrador', 'superadmin', 'cliente'] as $rol) {
            $this->actingAs($this->adminA)->postJson('/api/app/usuarios', $this->datos($rol))
                ->assertStatus(422)
                ->assertJsonPath('errors.rol.0', 'No puede asignar ese rol.');
        }
    }

    public function test_operador_y_supervisor_no_gestionan_personal(): void
    {
        foreach ([Rol::Operador, Rol::Supervisor] as $rol) {
            $actor = $this->personal($rol, $this->empresaA);
            $this->actingAs($actor)->getJson('/api/app/usuarios')->assertForbidden();
            $this->actingAs($actor)->postJson('/api/app/usuarios', $this->datos('operador'))->assertForbidden();
        }
    }

    public function test_sin_sesion_responde_401_y_cliente_sin_empresa_403(): void
    {
        $this->getJson('/api/app/usuarios')->assertUnauthorized();

        $this->actingAs(User::factory()->create())->getJson('/api/app/usuarios')
            ->assertForbidden()->assertJsonPath('code', 'SIN_EMPRESA');
    }

    public function test_personal_de_empresa_suspendida_recibe_403(): void
    {
        $this->empresaA->update(['activa' => false]);

        $this->actingAs($this->adminA)->getJson('/api/app/usuarios')
            ->assertForbidden()->assertJsonPath('code', 'EMPRESA_SUSPENDIDA');
    }

    public function test_aislamiento_administrador_de_a_no_ve_ni_modifica_personal_de_b(): void
    {
        $empresaB = Empresa::factory()->create();
        $operadorB = $this->personal(Rol::Operador, $empresaB);
        $operadorA = $this->personal(Rol::Operador, $this->empresaA);

        $this->actingAs($this->adminA)->getJson('/api/app/usuarios')
            ->assertOk()
            ->assertJsonFragment(['uuid' => $operadorA->uuid])
            ->assertJsonMissing(['uuid' => $operadorB->uuid]);

        $base = "/api/app/usuarios/{$operadorB->uuid}";
        $this->actingAs($this->adminA)->getJson($base)->assertNotFound();
        $this->actingAs($this->adminA)->patchJson($base, ['nombre' => 'Intruso'])->assertNotFound();
        $this->actingAs($this->adminA)->postJson("{$base}/desactivar")->assertNotFound();

        // Los clientes son globales y no forman parte del personal de ninguna empresa.
        $cliente = User::factory()->create();
        $this->actingAs($this->adminA)->getJson("/api/app/usuarios/{$cliente->uuid}")->assertNotFound();

        $this->assertNotSame('Intruso', $operadorB->fresh()->nombre);
        $this->assertTrue($operadorB->fresh()->is_active);
    }

    public function test_cambio_de_rol_revoca_sesiones_y_se_audita(): void
    {
        $operador = $this->personal(Rol::Operador, $this->empresaA);
        $operador->createToken('prueba');
        DB::table('sessions')->insert(['id' => 's1', 'user_id' => $operador->id, 'payload' => '', 'last_activity' => time()]);

        $this->actingAs($this->adminA)->patchJson("/api/app/usuarios/{$operador->uuid}", ['rol' => 'supervisor'])
            ->assertOk()->assertJsonPath('data.rol.slug', 'supervisor');

        $this->assertDatabaseMissing('sessions', ['user_id' => $operador->id]);
        $this->assertSame(0, $operador->tokens()->count());
        $this->assertDatabaseHas(AuditLog::class, ['accion' => 'rol_cambiado', 'entidad_id' => $operador->id]);
    }

    public function test_no_puede_modificar_a_otro_administrador_ni_a_si_mismo(): void
    {
        $otroAdmin = $this->personal(Rol::Administrador, $this->empresaA);

        $this->actingAs($this->adminA)->patchJson("/api/app/usuarios/{$otroAdmin->uuid}", ['rol' => 'operador'])->assertForbidden();
        $this->actingAs($this->adminA)->postJson("/api/app/usuarios/{$otroAdmin->uuid}/desactivar")->assertForbidden();
        $this->actingAs($this->adminA)->postJson("/api/app/usuarios/{$this->adminA->uuid}/desactivar")->assertForbidden();
        $this->actingAs($this->adminA)->patchJson("/api/app/usuarios/{$this->adminA->uuid}", ['rol' => 'supervisor'])->assertForbidden();
    }

    public function test_desactivar_y_activar_revoca_sesiones(): void
    {
        $supervisor = $this->personal(Rol::Supervisor, $this->empresaA);
        DB::table('sessions')->insert(['id' => 's2', 'user_id' => $supervisor->id, 'payload' => '', 'last_activity' => time()]);

        $this->actingAs($this->adminA)->postJson("/api/app/usuarios/{$supervisor->uuid}/desactivar")
            ->assertOk()->assertJsonPath('data.activo', false);
        $this->assertDatabaseMissing('sessions', ['user_id' => $supervisor->id]);

        $this->actingAs($this->adminA)->postJson("/api/app/usuarios/{$supervisor->uuid}/activar")
            ->assertOk()->assertJsonPath('data.activo', true);
    }

    public function test_validacion_al_crear_personal(): void
    {
        $this->actingAs($this->adminA)->postJson('/api/app/usuarios', ['email' => 'x', 'telefono' => 'abc'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['nombre', 'email', 'telefono', 'password', 'rol']);
    }
}
