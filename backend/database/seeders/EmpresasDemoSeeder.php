<?php

namespace Database\Seeders;

use App\Enums\Rol;
use App\Models\Empresa;
use App\Models\Role;
use App\Models\User;
use App\Models\ZonaEnvio;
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

    /** Nombres ficticios del personal por empresa: administrador, supervisor, operador y repartidor. */
    private const PERSONAL = [
        'cafe-aroma' => ['Carla Vera', 'Diego Salazar', 'Marta León', 'Jorge Pincay'],
        'esquina-del-te' => ['Rosa Mendoza', 'Pablo Quimí', 'Elena Rivas', 'Andrés Tomalá'],
    ];

    public function run(EmpresaService $empresas): void
    {
        $password = (string) config('plataforma.demo_password');

        foreach (self::EMPRESAS as $datos) {
            [$admin, $supervisor, $operador, $repartidor] = self::PERSONAL[$datos['slug']];
            $empresa = Empresa::query()->where('slug', $datos['slug'])->first()
                ?? $empresas->crear([...$datos, 'email' => "contacto@{$datos['slug']}.test"], [
                    'nombre' => $admin,
                    'email' => "admin@{$datos['slug']}.test",
                    'password' => $password,
                ], null);

            foreach ([[Rol::Supervisor, $supervisor], [Rol::Operador, $operador], [Rol::Repartidor, $repartidor]] as [$rol, $nombre]) {
                $this->usuario("{$rol->value}@{$datos['slug']}.test", $nombre, $rol, $password, $empresa);
            }

            $this->entregaADomicilio($empresa);
        }

        foreach (['ana.cliente@correo.test' => 'Ana Torres', 'luis.cliente@correo.test' => 'Luis Mora'] as $email => $nombre) {
            $this->usuario($email, $nombre, Rol::Cliente, $password);
        }
    }

    /** Domicilio activo con dos zonas ficticias: mínimo $5, envío gratis desde $25. */
    private function entregaADomicilio(Empresa $empresa): void
    {
        $empresa->configuracion()->updateOrCreate([], [
            'entrega_domicilio' => true, 'pedido_minimo_domicilio' => '5.00', 'envio_gratis_desde' => '25.00',
        ]);

        foreach (['Centro' => '1.50', 'Norte' => '2.50'] as $nombre => $costo) {
            $existe = ZonaEnvio::query()->withoutGlobalScopes()->where('empresa_id', $empresa->id)->where('nombre', $nombre)->exists();

            if (! $existe) {
                (new ZonaEnvio(['nombre' => $nombre, 'costo' => $costo]))->empresa()->associate($empresa)->save();
            }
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
