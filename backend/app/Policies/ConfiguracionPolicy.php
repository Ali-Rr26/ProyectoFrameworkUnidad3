<?php

namespace App\Policies;

use App\Enums\Permiso;
use App\Models\CierreEspecial;
use App\Models\User;
use App\Policies\Concerns\VerificaEmpresa;
use Illuminate\Auth\Access\Response;

/** Horario, cierres y parámetros de la empresa: `configuracion.gestionar` (spec §4.9.3). */
class ConfiguracionPolicy
{
    use VerificaEmpresa;

    public function delete(User $actor, CierreEspecial $cierre): Response
    {
        return $this->deLaEmpresa($cierre) ?? $this->permitirSi($actor->tienePermiso(Permiso::ConfiguracionGestionar));
    }
}
