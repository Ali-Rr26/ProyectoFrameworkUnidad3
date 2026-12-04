<?php

namespace App\Models;

use App\Models\Concerns\BelongsToEmpresa;
use App\Models\Concerns\TieneUuid;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property CarbonInterface $fecha
 */
#[Fillable(['fecha', 'motivo'])]
class CierreEspecial extends Model
{
    use BelongsToEmpresa, TieneUuid;

    protected $table = 'cierres_especiales';

    protected function casts(): array
    {
        return ['fecha' => 'date'];
    }
}
