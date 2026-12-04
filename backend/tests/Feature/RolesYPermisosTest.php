<?php

namespace Tests\Feature;

use App\Enums\Permiso;
use App\Enums\Rol;
use App\Exceptions\OperacionNoPermitidaException;
use App\Models\Empresa;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\Usuarios\UserService;
use Database\Seeders\RolesYPermisosSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class RolesYPermisosTest extends TestCase
{
    use RefreshDatabase;

    /** Matriz §4.9.4 tal como la exige la especificación. */
    private const MATRIZ = [
        'cliente' => ['catalogo.ver', 'pedidos.crear', 'pedidos.ver_propios', 'pedidos.cancelar_propios', 'reservas.crear', 'reservas.ver_propias', 'reservas.cancelar_propias'],
        'operador' => ['catalogo.ver', 'pedidos.ver_todos', 'pedidos.procesar', 'pagos.verificar', 'reservas.ver_todas', 'reservas.gestionar', 'usuarios.ver'],
        'supervisor' => ['catalogo.ver', 'disponibilidad.gestionar', 'pedidos.ver_todos', 'pedidos.procesar', 'pedidos.cancelar_confirmados', 'pedidos.anular', 'pagos.verificar', 'pagos.reembolsar', 'reservas.ver_todas', 'reservas.gestionar', 'reservas.aprobar', 'usuarios.ver', 'reportes.operativos', 'auditoria.operaciones'],
        'administrador' => ['catalogo.ver', 'catalogo.gestionar', 'disponibilidad.gestionar', 'pedidos.ver_todos', 'pedidos.procesar', 'pedidos.cancelar_confirmados', 'pedidos.anular', 'pagos.verificar', 'pagos.reembolsar', 'reservas.ver_todas', 'reservas.gestionar', 'reservas.aprobar', 'usuarios.ver', 'usuarios.gestionar', 'roles.asignar', 'reportes.operativos', 'reportes.completos', 'configuracion.gestionar', 'auditoria.operaciones', 'auditoria.completa'],
    ];

    public function test_la_matriz_sembrada_coincide_con_la_especificacion(): void
    {
        $this->seed(RolesYPermisosSeeder::class); // segunda ejecución: idempotente

        foreach (self::MATRIZ as $slug => $esperados) {
            $this->assertEqualsCanonicalizing($esperados, Role::query()->where('slug', $slug)->firstOrFail()->permissions()->pluck('slug')->all(), $slug);
        }

        $superadmin = Role::porRol(Rol::Superadmin)->permissions()->pluck('slug')->all();
        $this->assertContains('empresas.gestionar', $superadmin);
        $this->assertNotContains('pedidos.crear', $superadmin);
        $this->assertSame(count(Permiso::cases()), Permission::query()->count());
    }

    public function test_las_gates_verifican_permisos_y_el_superadmin_recibe_todo(): void
    {
        $operador = $this->personal(Rol::Operador);
        $superadmin = User::factory()->superadmin()->create();

        $this->assertTrue(Gate::forUser($operador)->allows('pedidos.procesar'));
        $this->assertFalse(Gate::forUser($operador)->allows('pedidos.anular'));
        $this->assertFalse(Gate::forUser($operador)->allows('plataforma'));
        $this->assertTrue(Gate::forUser($superadmin)->allows('plataforma'));
        $this->assertTrue(Gate::forUser($superadmin)->allows('pedidos.anular'));
    }

    public function test_la_base_exige_empresa_al_personal_y_la_prohibe_a_clientes(): void
    {
        $empresa = Empresa::factory()->create();

        $this->expectException(QueryException::class);
        User::factory()->create(['empresa_id' => $empresa->id]); // Cliente con empresa
    }

    public function test_la_base_rechaza_personal_sin_empresa(): void
    {
        $this->expectException(QueryException::class);
        User::factory()->create(['role_id' => Role::porRol(Rol::Operador)->id]);
    }

    public function test_no_se_puede_desactivar_al_ultimo_superadmin(): void
    {
        $sa = User::factory()->superadmin()->create();
        $otro = User::factory()->superadmin()->create();
        $servicio = app(UserService::class);

        $servicio->desactivar($otro, $sa);
        $this->assertFalse($otro->fresh()->is_active);

        $this->expectException(OperacionNoPermitidaException::class);
        $servicio->desactivar($sa, User::factory()->superadmin()->inactivo()->create());
    }

    public function test_nadie_se_desactiva_a_si_mismo(): void
    {
        $sa = User::factory()->superadmin()->create();
        User::factory()->superadmin()->create();

        $this->expectException(OperacionNoPermitidaException::class);
        app(UserService::class)->desactivar($sa, $sa);
    }
}
