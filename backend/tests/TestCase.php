<?php

namespace Tests;

use App\Enums\Rol;
use App\Models\Empresa;
use App\Models\User;
use Database\Seeders\RolesYPermisosSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** Roles y permisos sembrados en las pruebas que usan RefreshDatabase. */
    protected string $seeder = RolesYPermisosSeeder::class;

    protected bool $seed = true;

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
