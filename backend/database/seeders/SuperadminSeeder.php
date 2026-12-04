<?php

namespace Database\Seeders;

use App\Enums\Rol;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/** Superadmin inicial con credenciales del `.env` (spec §4.9.1). Idempotente. */
class SuperadminSeeder extends Seeder
{
    public function run(): void
    {
        $datos = config('plataforma.superadmin');

        if (blank($datos['password'])) {
            throw new RuntimeException('Defina SUPERADMIN_PASSWORD en backend/.env antes de ejecutar los seeders.');
        }

        $user = User::query()->firstOrNew(['email' => $datos['email']]);
        $user->fill([
            'nombre' => $datos['nombre'],
            'role_id' => Role::porRol(Rol::Superadmin)->id,
            'is_active' => true,
        ]);

        // La contraseña solo se fija al crearlo: volver a sembrar no la restablece.
        if (! $user->exists) {
            $user->password = $datos['password'];
        }

        $user->save();
    }
}
