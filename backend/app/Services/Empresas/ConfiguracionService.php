<?php

namespace App\Services\Empresas;

use App\Events\AccionAuditable;
use App\Models\Configuracion;
use App\Models\Empresa;
use App\Models\User;

/** Parámetros de negocio por empresa (spec §1.8); los cambios se auditan (spec §4.9.5). */
class ConfiguracionService
{
    public function de(Empresa $empresa): Configuracion
    {
        return $empresa->configuracion()->firstOrCreate();
    }

    /** @param  array<string, mixed>  $datos */
    public function actualizar(Empresa $empresa, array $datos, User $actor): Configuracion
    {
        $configuracion = $this->de($empresa);
        $antes = $configuracion->only(array_keys($datos));
        $configuracion->update($datos);

        if ($configuracion->wasChanged()) {
            event(new AccionAuditable('configuracion_actualizada', $actor, $configuracion, $antes, $configuracion->only(array_keys($datos)), $empresa->id));
        }

        return $configuracion;
    }
}
