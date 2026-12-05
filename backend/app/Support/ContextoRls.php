<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Lleva la empresa de la petición a PostgreSQL (`app.empresa_id`) para que las políticas
 * Row-Level Security filtren aunque el código olvide EmpresaScope. Singleton: la variable
 * vive en la conexión, así que se limpia al terminar la petición y cada trabajo en cola.
 */
final class ContextoRls
{
    private bool $fijado = false;

    public function fijarEmpresa(?int $empresaId): void
    {
        if (DB::getDriverName() !== 'pgsql' || ($empresaId === null && ! $this->fijado)) {
            return;
        }

        DB::select("select set_config('app.empresa_id', ?, false)", [$empresaId === null ? '' : (string) $empresaId]);
        $this->fijado = $empresaId !== null;
    }

    public function limpiar(): void
    {
        $this->fijarEmpresa(null);
    }
}
