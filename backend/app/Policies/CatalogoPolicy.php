<?php

namespace App\Policies;

use App\Enums\Permiso;
use App\Models\User;
use App\Policies\Concerns\VerificaEmpresa;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;

/**
 * Categorías, productos, mesas y bloqueos de la empresa actual. Consultar:
 * `catalogo.ver`; administrar: `catalogo.gestionar` (Administrador);
 * disponibilidad del día: `disponibilidad.gestionar` (Supervisor). Spec §4.9.2–4.9.4.
 */
class CatalogoPolicy
{
    use VerificaEmpresa;

    public function viewAny(User $actor): bool
    {
        return $actor->tienePermiso(Permiso::CatalogoVer);
    }

    public function view(User $actor, Model $recurso): Response
    {
        return $this->deLaEmpresa($recurso) ?? $this->permitirSi($actor->tienePermiso(Permiso::CatalogoVer));
    }

    public function create(User $actor): bool
    {
        return $actor->tienePermiso(Permiso::CatalogoGestionar);
    }

    public function update(User $actor, Model $recurso): Response
    {
        return $this->deLaEmpresa($recurso) ?? $this->permitirSi($actor->tienePermiso(Permiso::CatalogoGestionar));
    }

    public function delete(User $actor, Model $recurso): Response
    {
        return $this->update($actor, $recurso);
    }

    public function gestionarDisponibilidad(User $actor, Model $recurso): Response
    {
        return $this->deLaEmpresa($recurso) ?? $this->permitirSi($actor->tienePermiso(Permiso::DisponibilidadGestionar));
    }
}
