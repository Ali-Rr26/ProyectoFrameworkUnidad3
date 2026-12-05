<?php

namespace App\Models;

use App\Models\Concerns\BelongsToEmpresa;
use App\Models\Concerns\TieneUuid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Zona de reparto de una empresa con su recargo por envío.
 *
 * @property string $costo
 * @property bool $activa
 */
#[Fillable(['nombre', 'costo', 'activa'])]
class ZonaEnvio extends Model
{
    use BelongsToEmpresa, TieneUuid;

    protected $table = 'zonas_envio';

    protected function casts(): array
    {
        return [
            'costo' => 'decimal:2',
            'activa' => 'boolean',
        ];
    }
}
