<?php

namespace App\Services\Empresas;

use App\Enums\Rol;
use App\Events\AccionAuditable;
use App\Models\Empresa;
use App\Models\Role;
use App\Models\User;
use App\Services\Usuarios\UserService;
use Illuminate\Support\Facades\DB;

/** Funciones de plataforma del Superadmin sobre las empresas (spec §1.8). */
class EmpresaService
{
    private const CAMPOS_AUDITABLES = ['nombre', 'slug', 'ruc', 'email', 'telefono', 'direccion', 'zona_horaria', 'activa'];

    public function __construct(private readonly UserService $users) {}

    /**
     * Alta de la empresa con su configuración, su horario por defecto y su primer
     * Administrador, todo en una transacción.
     *
     * @param  array<string, mixed>  $datos
     * @param  array{nombre: string, email: string, telefono?: string|null, password: string}  $administrador
     */
    public function crear(array $datos, array $administrador, ?User $actor): Empresa
    {
        return DB::transaction(function () use ($datos, $administrador, $actor): Empresa {
            $empresa = Empresa::query()->create([
                ...$datos,
                'zona_horaria' => $datos['zona_horaria'] ?? config('plataforma.zona_horaria_por_defecto'),
            ]);

            $empresa->configuracion()->create();
            $empresa->horarios()->createMany(array_map(fn (int $dia): array => [
                'dia_semana' => $dia,
                'apertura' => config('plataforma.horario_por_defecto.apertura'),
                'cierre' => config('plataforma.horario_por_defecto.cierre'),
            ], range(1, 7)));

            $admin = $empresa->usuarios()->create([
                ...$administrador,
                'role_id' => Role::porRol(Rol::Administrador)->id,
            ]);

            event(new AccionAuditable('empresa_creada', $actor, $empresa, null, [
                ...$empresa->only(self::CAMPOS_AUDITABLES),
                'administrador' => $admin->email,
            ], $empresa->id));

            return $empresa;
        });
    }

    /** @param  array<string, mixed>  $datos */
    public function actualizar(Empresa $empresa, array $datos, User $actor): Empresa
    {
        return DB::transaction(function () use ($empresa, $datos, $actor): Empresa {
            $antes = $empresa->only(self::CAMPOS_AUDITABLES);
            $empresa->update($datos);

            if ($empresa->wasChanged()) {
                event(new AccionAuditable('empresa_actualizada', $actor, $empresa, $antes, $empresa->only(self::CAMPOS_AUDITABLES), $empresa->id));
            }

            return $empresa;
        });
    }

    /** Una empresa suspendida conserva sus datos, pero su personal pierde el acceso. */
    public function suspender(Empresa $empresa, User $actor): Empresa
    {
        return DB::transaction(function () use ($empresa, $actor): Empresa {
            $empresa->update(['activa' => false]);
            $empresa->usuarios()->each(fn (User $user) => $this->users->revocarSesiones($user));
            event(new AccionAuditable('empresa_suspendida', $actor, $empresa, ['activa' => true], ['activa' => false], $empresa->id));

            return $empresa;
        });
    }

    public function reactivar(Empresa $empresa, User $actor): Empresa
    {
        $empresa->update(['activa' => true]);
        event(new AccionAuditable('empresa_reactivada', $actor, $empresa, ['activa' => false], ['activa' => true], $empresa->id));

        return $empresa;
    }
}
