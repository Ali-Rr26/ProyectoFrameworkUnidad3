<?php

namespace App\Models\Scopes;

use App\Support\EmpresaActual;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Filtra por la empresa actual (spec §1.8 «Aislamiento obligatorio»). Sin empresa
 * resuelta (consola, seeders, zona del Cliente) no filtra: allí el acceso se acota
 * por propiedad del recurso en las Policies.
 *
 * @template TModel of Model
 *
 * @implements Scope<TModel>
 */
class EmpresaScope implements Scope
{
    /**
     * @param  Builder<covariant TModel>  $builder
     * @param  TModel  $model
     */
    public function apply(Builder $builder, Model $model): void
    {
        $empresaId = app(EmpresaActual::class)->id();

        if ($empresaId !== null) {
            $builder->where($model->qualifyColumn('empresa_id'), $empresaId);
        }
    }
}
