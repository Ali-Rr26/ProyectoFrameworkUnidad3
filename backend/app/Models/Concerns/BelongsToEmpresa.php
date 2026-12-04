<?php

namespace App\Models\Concerns;

use App\Models\Empresa;
use App\Models\Scopes\EmpresaScope;
use App\Support\EmpresaActual;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Para todo modelo del negocio: aplica EmpresaScope y asigna `empresa_id` al crear.
 *
 * @mixin Model
 */
trait BelongsToEmpresa
{
    public static function bootBelongsToEmpresa(): void
    {
        static::addGlobalScope(new EmpresaScope);

        static::creating(function (Model $model): void {
            $empresaId = app(EmpresaActual::class)->id();

            if ($empresaId !== null && $model->getAttribute('empresa_id') === null) {
                $model->setAttribute('empresa_id', $empresaId);
            }
        });
    }

    /** @return BelongsTo<Empresa, $this> */
    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }
}
