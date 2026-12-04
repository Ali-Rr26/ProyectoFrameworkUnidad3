<?php

namespace Tests\Feature\Plataforma;

use App\Enums\Rol;
use App\Models\AuditLog;
use App\Models\Empresa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class EmpresaTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, mixed> */
    private function datosEmpresa(array $cambios = []): array
    {
        return [
            'nombre' => 'Café del Puerto',
            'ruc' => '0991234567001',
            'email' => 'contacto@puerto.test',
            'administrador' => [
                'nombre' => 'Marta Pérez',
                'email' => 'marta@puerto.test',
                'password' => 'secreta123',
                'password_confirmation' => 'secreta123',
            ],
            ...$cambios,
        ];
    }

    public function test_superadmin_da_de_alta_empresa_con_su_administrador_configuracion_y_horario(): void
    {
        $sa = User::factory()->superadmin()->create();

        $this->actingAs($sa)->postJson('/api/plataforma/empresas', $this->datosEmpresa())
            ->assertCreated()
            ->assertJsonPath('data.slug', 'cafe-del-puerto')
            ->assertJsonPath('data.zona_horaria', 'America/Guayaquil')
            ->assertJsonMissingPath('data.id');

        $empresa = Empresa::query()->where('slug', 'cafe-del-puerto')->firstOrFail();
        $admin = User::query()->where('email', 'marta@puerto.test')->firstOrFail();

        $this->assertSame($empresa->id, $admin->empresa_id);
        $this->assertTrue($admin->role->esRol(Rol::Administrador));
        $this->assertNotNull($empresa->configuracion()->first());
        $this->assertSame(7, $empresa->horarios()->count());
        $this->assertDatabaseHas(AuditLog::class, ['accion' => 'empresa_creada', 'user_id' => $sa->id]);
    }

    public function test_alta_es_atomica_si_falla_el_administrador(): void
    {
        $sa = User::factory()->superadmin()->create();
        DB::unprepared("CREATE FUNCTION fallar() RETURNS trigger AS \$\$ BEGIN RAISE EXCEPTION 'falla' USING ERRCODE = 'check_violation'; END; \$\$ LANGUAGE plpgsql;
            CREATE TRIGGER fallar_admin BEFORE INSERT ON users FOR EACH ROW EXECUTE FUNCTION fallar();");

        $this->actingAs($sa)->postJson('/api/plataforma/empresas', $this->datosEmpresa())
            ->assertStatus(409)->assertJsonPath('code', 'CONFLICTO');

        $this->assertDatabaseCount(Empresa::class, 0);
        $this->assertDatabaseCount('horarios_atencion', 0);
    }

    public function test_alta_valida_ruc_slug_y_correo_del_administrador(): void
    {
        $sa = User::factory()->superadmin()->create();
        Empresa::factory()->create(['ruc' => '0991234567001']);

        $this->actingAs($sa)->postJson('/api/plataforma/empresas', $this->datosEmpresa([
            'ruc' => '0991234567001',
            'administrador' => ['email' => 'no-es-correo'],
        ]))->assertStatus(422)->assertJsonValidationErrors(['ruc', 'administrador.nombre', 'administrador.email', 'administrador.password']);
    }

    public function test_solo_el_superadmin_accede_a_la_plataforma(): void
    {
        $this->getJson('/api/plataforma/empresas')->assertUnauthorized();

        foreach ([Rol::Administrador, Rol::Supervisor, Rol::Operador] as $rol) {
            $this->actingAs($this->personal($rol))->getJson('/api/plataforma/empresas')->assertForbidden();
        }

        $this->actingAs(User::factory()->create())
            ->postJson('/api/plataforma/empresas', $this->datosEmpresa())
            ->assertForbidden()
            ->assertJsonPath('code', 'SIN_PERMISO');
    }

    public function test_superadmin_lista_edita_suspende_y_reactiva(): void
    {
        $sa = User::factory()->superadmin()->create();
        $empresa = Empresa::factory()->create();
        Empresa::factory()->count(2)->create();

        $this->actingAs($sa)->getJson('/api/plataforma/empresas')
            ->assertOk()->assertJsonCount(3, 'data')->assertJsonStructure(['data', 'meta', 'links']);

        $this->actingAs($sa)->patchJson("/api/plataforma/empresas/{$empresa->uuid}", ['nombre' => 'Nuevo nombre'])
            ->assertOk()->assertJsonPath('data.nombre', 'Nuevo nombre');

        $this->actingAs($sa)->postJson("/api/plataforma/empresas/{$empresa->uuid}/suspender")
            ->assertOk()->assertJsonPath('data.activa', false);
        $this->actingAs($sa)->postJson("/api/plataforma/empresas/{$empresa->uuid}/reactivar")
            ->assertOk()->assertJsonPath('data.activa', true);

        $this->assertDatabaseHas(AuditLog::class, ['accion' => 'empresa_suspendida', 'empresa_id' => $empresa->id]);
    }

    public function test_suspender_revoca_las_sesiones_del_personal(): void
    {
        $sa = User::factory()->superadmin()->create();
        $empresa = Empresa::factory()->create();
        $operador = $this->personal(Rol::Operador, $empresa);
        $operador->createToken('prueba');
        DB::table('sessions')->insert(['id' => 's1', 'user_id' => $operador->id, 'payload' => '', 'last_activity' => time()]);

        $this->actingAs($sa)->postJson("/api/plataforma/empresas/{$empresa->uuid}/suspender")->assertOk();

        $this->assertDatabaseMissing('sessions', ['user_id' => $operador->id]);
        $this->assertSame(0, $operador->tokens()->count());
    }

    public function test_empresa_inexistente_responde_404(): void
    {
        $this->actingAs(User::factory()->superadmin()->create())
            ->getJson('/api/plataforma/empresas/00000000-0000-0000-0000-000000000000')
            ->assertNotFound()->assertJsonPath('code', 'NO_ENCONTRADO');
    }
}
