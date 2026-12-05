<?php

namespace App\Policies;

use App\Enums\Permiso;
use App\Models\CierreEspecial;
use App\Models\User;
use App\Models\ZonaEnvio;
use App\Policies\Concerns\VerificaEmpresa;
use Illuminate\Auth\Access\Response;

/** Horario, cierres, zonas de envío y parámetros de la empresa: `configuracion.gestionar` (spec §4.9.3). */
class ConfiguracionPolicy
{
    use VerificaEmpresa;

    public function viewAny(User $actor): bool
    {
        return $actor->tienePermiso(Permiso::ConfiguracionGestionar);
    }

    public function create(User $actor): bool
    {
        return $actor->tienePermiso(Permiso::ConfiguracionGestionar);
    }

    public function view(User $actor, ZonaEnvio $zona): Response
    {
        return $this->update($actor, $zona);
    }

    public function update(User $actor, ZonaEnvio $zona): Response
    {
        return $this->deLaEmpresa($zona) ?? $this->permitirSi($actor->tienePermiso(Permiso::ConfiguracionGestionar));
    }

    public function delete(User $actor, CierreEspecial $cierre): Response
    {
        return $this->deLaEmpresa($cierre) ?? $this->permitirSi($actor->tienePermiso(Permiso::ConfiguracionGestionar));
    }
}
