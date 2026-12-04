<?php

namespace Database\Factories;

use App\Enums\Rol;
use App\Models\Empresa;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Requiere los roles sembrados (RolesYPermisosSeeder). Por defecto crea un Cliente.
 *
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'nombre' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password1'),
            'remember_token' => Str::random(10),
            'role_id' => fn (): int => Role::porRol(Rol::Cliente)->id,
            'empresa_id' => null,
            'is_active' => true,
        ];
    }

    /** Personal de una empresa (Operador, Supervisor o Administrador). */
    public function personal(Rol $rol, ?Empresa $empresa = null): static
    {
        return $this->state(fn (): array => [
            'role_id' => Role::porRol($rol)->id,
            'empresa_id' => $empresa->id ?? Empresa::factory(),
        ]);
    }

    public function superadmin(): static
    {
        return $this->state(fn (): array => ['role_id' => Role::porRol(Rol::Superadmin)->id]);
    }

    public function inactivo(): static
    {
        return $this->state(['is_active' => false]);
    }
}
