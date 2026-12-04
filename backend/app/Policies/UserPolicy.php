<?php

namespace App\Policies;

use App\Enums\Permiso;
use App\Models\User;
use App\Policies\Concerns\VerificaEmpresa;
use Illuminate\Auth\Access\Response;

/**
 * Gestión del personal dentro de la empresa actual. Usuario de otra empresa → 404;
 * nadie modifica a un usuario de rango igual o superior ni a sí mismo (spec §4.9.5).
 * El acceso de Operador y Supervisor a clientes (`usuarios.ver`) llega con pedidos y reservas.
 */
class UserPolicy
{
    use VerificaEmpresa;

    public function viewAny(User $actor): bool
    {
        return $actor->tienePermiso(Permiso::UsuariosGestionar);
    }

    public function view(User $actor, User $user): Response
    {
        return $this->deLaEmpresa($user)
            ?? $this->permitirSi($actor->tienePermiso(Permiso::UsuariosGestionar));
    }

    public function create(User $actor): bool
    {
        return $actor->tienePermiso(Permiso::UsuariosGestionar);
    }

    public function update(User $actor, User $user): Response
    {
        return $this->deLaEmpresa($user)
            ?? $this->permitirSi(
                $actor->tienePermiso(Permiso::UsuariosGestionar)
                && ! $user->is($actor)
                && $user->nivel() < $actor->nivel(),
            );
    }

    public function cambiarEstado(User $actor, User $user): Response
    {
        return $this->update($actor, $user);
    }
}
