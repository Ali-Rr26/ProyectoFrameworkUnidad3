<?php

namespace App\Services\Usuarios;

use App\Enums\Rol;
use App\Events\AccionAuditable;
use App\Exceptions\OperacionNoPermitidaException;
use App\Models\Empresa;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Gestión del personal de una empresa con las reglas de spec §4.9.5. */
class UserService
{
    /** @param  array{nombre: string, email: string, telefono?: string|null, password: string, rol: string}  $datos */
    public function crearPersonal(Empresa $empresa, array $datos, User $actor): User
    {
        return DB::transaction(function () use ($empresa, $datos, $actor): User {
            $user = User::query()->create([
                'nombre' => $datos['nombre'],
                'email' => $datos['email'],
                'telefono' => $datos['telefono'] ?? null,
                'password' => $datos['password'],
                'role_id' => Role::porRol(Rol::from($datos['rol']))->id,
                'empresa_id' => $empresa->id,
            ]);

            event(new AccionAuditable('usuario_creado', $actor, $user, null, $this->auditable($user), $empresa->id));

            return $user;
        });
    }

    /** @param  array{nombre?: string, email?: string, telefono?: string|null, rol?: string}  $datos */
    public function actualizar(User $user, array $datos, User $actor): User
    {
        return DB::transaction(function () use ($user, $datos, $actor): User {
            $antes = $this->auditable($user);
            $rolAnterior = $user->role_id;

            $user->fill(array_intersect_key($datos, array_flip(['nombre', 'email', 'telefono'])));

            if (isset($datos['rol'])) {
                $user->role()->associate(Role::porRol(Rol::from($datos['rol'])));
            }

            $user->save();

            if ($user->role_id !== $rolAnterior) {
                $this->revocarSesiones($user);
                event(new AccionAuditable('rol_cambiado', $actor, $user, $antes, $this->auditable($user), $user->empresa_id));
            } elseif ($user->wasChanged()) {
                event(new AccionAuditable('usuario_actualizado', $actor, $user, $antes, $this->auditable($user), $user->empresa_id));
            }

            return $user;
        });
    }

    public function desactivar(User $user, User $actor): User
    {
        if ($user->is($actor)) {
            throw new OperacionNoPermitidaException('No puede desactivar su propia cuenta.');
        }

        return DB::transaction(function () use ($user, $actor): User {
            if ($user->esSuperadmin() && $this->superadminsActivos() <= 1) {
                throw new OperacionNoPermitidaException('No se puede desactivar al último Superadmin activo.');
            }

            $user->update(['is_active' => false]);
            $this->revocarSesiones($user);
            event(new AccionAuditable('usuario_desactivado', $actor, $user, ['is_active' => true], ['is_active' => false], $user->empresa_id));

            return $user;
        });
    }

    public function activar(User $user, User $actor): User
    {
        $user->update(['is_active' => true]);
        event(new AccionAuditable('usuario_activado', $actor, $user, ['is_active' => false], ['is_active' => true], $user->empresa_id));

        return $user;
    }

    /** Al desactivar o cambiar el rol se cierran sus sesiones y tokens (spec §4.9.5). */
    public function revocarSesiones(User $user): void
    {
        DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        $user->tokens()->delete();
        $user->forceFill(['remember_token' => null])->saveQuietly();
    }

    private function superadminsActivos(): int
    {
        // Bloqueo para que dos desactivaciones simultáneas no dejen la plataforma sin Superadmin.
        // PostgreSQL no admite FOR UPDATE con agregados: se bloquean las filas y se cuentan.
        return count(User::query()
            ->where('is_active', true)
            ->whereRelation('role', 'slug', Rol::Superadmin->value)
            ->lockForUpdate()
            ->pluck('id')
            ->all());
    }

    /** @return array<string, mixed> */
    private function auditable(User $user): array
    {
        return [
            'nombre' => $user->nombre,
            'email' => $user->email,
            'telefono' => $user->telefono,
            'rol' => Role::query()->whereKey($user->role_id)->value('slug'),
            'is_active' => $user->is_active,
        ];
    }
}
