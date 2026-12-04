<?php

namespace App\Policies;

use App\Enums\Permiso;
use App\Models\User;

/** Funciones de plataforma; en la práctica solo el Superadmin (Gate::before). */
class EmpresaPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->tienePermiso(Permiso::EmpresasGestionar);
    }

    public function view(User $actor): bool
    {
        return $actor->tienePermiso(Permiso::EmpresasGestionar);
    }

    public function create(User $actor): bool
    {
        return $actor->tienePermiso(Permiso::EmpresasGestionar);
    }

    public function update(User $actor): bool
    {
        return $actor->tienePermiso(Permiso::EmpresasGestionar);
    }
}
