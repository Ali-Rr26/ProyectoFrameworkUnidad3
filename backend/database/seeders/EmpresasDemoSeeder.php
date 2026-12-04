<?php

namespace Database\Seeders;

use App\Enums\Rol;
use App\Models\Empresa;
use App\Models\Role;
use App\Models\User;
use App\Services\Empresas\EmpresaService;
use Illuminate\Database\Seeder;

/**
 * Dos empresas ficticias con personal de cada rol y clientes compartidos, para
 * demostrar el aislamiento (spec §1.8 «Datos de prueba»). Idempotente.
 * Contraseña de todos: DEMO_PASSWORD.
 */
class EmpresasDemoSeeder extends Seeder
{
    private const EMPRESAS = [
        ['nombre' => 'Café Aroma', 'slug' => 'cafe-aroma', 'ruc' => '0990000001001', 'telefono' => '042000001', 'direccion' => 'Av. Principal 101, Salinas'],
        ['nombre' => 'La Esquina del Té', 'slug' => 'esquina-del-te', 'ruc' => '0990000002001', 'telefono' => '042000002', 'direccion' => 'Calle 5 y Av. 9, La Libertad'],
    ];

    public function run(EmpresaService $empresas): void
    {
        $password = (string) config('plataforma.demo_password');

        foreach (self::EMPRESAS as $datos) {
            $empresa = Empresa::query()->where('slug', $datos['slug'])->first()
                ?? $empresas->crear([...$datos, 'email' => "contacto@{$datos['slug']}.test"], [
                    'nombre' => "Administración {$datos['nombre']}",
                    'email' => "admin@{$datos['slug']}.test",
                    'password' => $password,
                ], null);

            foreach ([Rol::Supervisor, Rol::Operador] as $rol) {
                $this->usuario("{$rol->value}@{$datos['slug']}.test", "{$rol->nombre()} {$datos['nombre']}", $rol, $password, $empresa);
            }
        }

        foreach (['ana.cliente@correo.test' => 'Ana Torres', 'luis.cliente@correo.test' => 'Luis Mora'] as $email => $nombre) {
            $this->usuario($email, $nombre, Rol::Cliente, $password);
        }
    }

    private function usuario(string $email, string $nombre, Rol $rol, string $password, ?Empresa $empresa = null): void
    {
        User::query()->firstOrCreate(['email' => $email], [
            'nombre' => $nombre,
            'password' => $password,
            'role_id' => Role::porRol($rol)->id,
            'empresa_id' => $empresa?->id,
        ]);
    }
}
