<?php

namespace App\Policies\Concerns;

use App\Support\EmpresaActual;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;

/**
 * Recurso de otra empresa → 404 (reglas/02 «Multiempresa», punto 3). El route model
 * binding corre antes que ResolveEmpresa, así que esta comprobación es obligatoria.
 */
trait VerificaEmpresa
{
    protected function deLaEmpresa(Model $recurso): ?Response
    {
        $empresaId = app(EmpresaActual::class)->id();

        return $empresaId !== null && $recurso->getAttribute('empresa_id') === $empresaId
            ? null
            : Response::denyAsNotFound();
    }

    protected function permitirSi(bool $condicion): Response
    {
        return $condicion ? Response::allow() : Response::deny();
    }
}
