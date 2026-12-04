<?php

namespace Database\Seeders;

use App\Enums\Permiso;
use App\Enums\Rol;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

/** Catálogo de permisos y matriz §4.9.4. Idempotente: se puede ejecutar varias veces. */
class RolesYPermisosSeeder extends Seeder
{
    public function run(): void
    {
        $permisos = collect(Permiso::cases())->mapWithKeys(fn (Permiso $p): array => [
            $p->value => Permission::query()->updateOrCreate(['slug' => $p->value], ['nombre' => $p->descripcion()])->id,
        ]);

        foreach (Rol::cases() as $rol) {
            $role = Role::query()->updateOrCreate(['slug' => $rol->value], [
                'nombre' => $rol->nombre(),
                'nivel' => $rol->nivel(),
                'requiere_empresa' => $rol->requiereEmpresa(),
            ]);

            $role->permissions()->sync(array_map(fn (Permiso $p): int => $permisos[$p->value], $rol->permisos()));
        }
    }
}
