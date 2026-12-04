<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/** Orden: catálogos → plataforma → datos de demostración (reglas/08). */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([RolesYPermisosSeeder::class, SuperadminSeeder::class]);

        if (! app()->isProduction()) {
            $this->call([EmpresasDemoSeeder::class, CatalogoDemoSeeder::class]);
        }
    }
}
