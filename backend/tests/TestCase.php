<?php

namespace Tests;

use App\Enums\Rol;
use App\Jobs\GenerarComprobantePedido;
use App\Models\Empresa;
use App\Models\User;
use Database\Seeders\RolesYPermisosSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Queue;

abstract class TestCase extends BaseTestCase
{
    /** Roles y permisos sembrados en las pruebas que usan RefreshDatabase. */
    protected string $seeder = RolesYPermisosSeeder::class;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        // El PDF del pedido no se genera en cada prueba (ComprobantePedidoTest lo cubre).
        Queue::fake([GenerarComprobantePedido::class]);
    }

    /** Petición desde la SPA: Sanctum inicia la sesión por cookie (statefulApi). */
    protected function spa(): static
    {
        return $this->withHeader('Referer', config('plataforma.frontend_url'));
    }

    protected function personal(Rol $rol, ?Empresa $empresa = null): User
    {
        return User::factory()->personal($rol, $empresa)->create();
    }
}
