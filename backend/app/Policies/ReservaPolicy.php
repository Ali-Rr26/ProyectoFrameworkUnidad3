<?php

namespace App\Policies;

use App\Enums\Permiso;
use App\Models\Reserva;
use App\Models\User;
use App\Policies\Concerns\VerificaEmpresa;
use Illuminate\Auth\Access\Response;

/** Permisos sobre reservas (spec §4.9.3–4.9.5). Ajena → 404; la transición la valida el servicio. */
class ReservaPolicy
{
    use VerificaEmpresa;

    public function create(User $actor): bool
    {
        return $actor->tienePermiso(Permiso::ReservasCrear);
    }

    public function verPropia(User $actor, Reserva $reserva): Response
    {
        return $reserva->esDe($actor) && $actor->tienePermiso(Permiso::ReservasVerPropias)
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function cancelarPropia(User $actor, Reserva $reserva): Response
    {
        return $this->verPropia($actor, $reserva)->allowed()
            ? $this->permitirSi($actor->tienePermiso(Permiso::ReservasCancelarPropias))
            : Response::denyAsNotFound();
    }

    public function viewAny(User $actor): bool
    {
        return $actor->tienePermiso(Permiso::ReservasVerTodas);
    }

    public function view(User $actor, Reserva $reserva): Response
    {
        return $this->deLaEmpresa($reserva) ?? $this->permitirSi($actor->tienePermiso(Permiso::ReservasVerTodas));
    }

    /** Check-in, completar, no asistió y cancelar con motivo. */
    public function gestionar(User $actor, Reserva $reserva): Response
    {
        return $this->deLaEmpresa($reserva) ?? $this->permitirSi($actor->tienePermiso(Permiso::ReservasGestionar));
    }

    /** Aprobar o rechazar grupos grandes. */
    public function aprobar(User $actor, Reserva $reserva): Response
    {
        return $this->deLaEmpresa($reserva) ?? $this->permitirSi($actor->tienePermiso(Permiso::ReservasAprobar));
    }
}
