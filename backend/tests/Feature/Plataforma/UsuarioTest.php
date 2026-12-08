<?php

namespace Tests\Feature\Plataforma;

use App\Enums\Rol;
use App\Models\AuditLog;
use App\Models\Empresa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Superadmin: alta de personal en cualquier empresa y listado global. */
class UsuarioTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, mixed> */
    private function datos(Empresa $empresa, string $rol = 'administrador'): array
    {
        return [
            'nombre' => 'Lucía Paredes',
            'email' => 'lucia@puerto.test',
            'password' => 'secreta123',
            'password_confirmation' => 'secreta123',
            'rol' => $rol,
            'empresa' => $empresa->uuid,
        ];
    }

    public function test_superadmin_crea_usuario_con_rol_en_la_empresa_elegida(): void
    {
        $sa = User::factory()->superadmin()->create();
        $empresa = Empresa::factory()->create();

        $this->actingAs($sa)->postJson('/api/plataforma/usuarios', $this->datos($empresa))
            ->assertCreated()
            ->assertJsonPath('data.rol.slug', 'administrador')
            ->assertJsonPath('data.empresa.uuid', $empresa->uuid);

        $this->assertSame($empresa->id, User::query()->where('email', 'lucia@puerto.test')->value('empresa_id'));
        $this->assertDatabaseHas(AuditLog::class, ['accion' => 'usuario_creado', 'empresa_id' => $empresa->id]);
    }

    public function test_no_asigna_superadmin_ni_cliente_y_exige_empresa(): void
    {
        $sa = User::factory()->superadmin()->create();
        $empresa = Empresa::factory()->create();

        foreach (['superadmin', 'cliente'] as $rol) {
            $this->actingAs($sa)->postJson('/api/plataforma/usuarios', $this->datos($empresa, $rol))
                ->assertUnprocessable()->assertJsonValidationErrors('rol');
        }
        $this->actingAs($sa)->postJson('/api/plataforma/usuarios', [...$this->datos($empresa), 'empresa' => null])
            ->assertUnprocessable()->assertJsonValidationErrors('empresa');
    }

    public function test_lista_y_filtra_por_empresa(): void
    {
        $sa = User::factory()->superadmin()->create();
        [$a, $b] = Empresa::factory()->count(2)->create();
        $this->personal(Rol::Operador, $a);
        $this->personal(Rol::Operador, $b);

        $this->actingAs($sa)->getJson("/api/plataforma/usuarios?empresa={$a->uuid}")
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.empresa.uuid', $a->uuid);
    }

    public function test_solo_superadmin(): void
    {
        $admin = $this->personal(Rol::Administrador, Empresa::factory()->create());

        $this->actingAs($admin)->getJson('/api/plataforma/usuarios')->assertForbidden();
        $this->actingAs($admin)->postJson('/api/plataforma/usuarios', [])->assertForbidden();
    }
}
