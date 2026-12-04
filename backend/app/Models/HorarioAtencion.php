<?php

namespace App\Models;

use App\Models\Concerns\BelongsToEmpresa;
use App\Models\Concerns\TieneUuid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['dia_semana', 'apertura', 'cierre', 'activo'])]
class HorarioAtencion extends Model
{
    use BelongsToEmpresa, TieneUuid;

    protected $table = 'horarios_atencion';

    protected function casts(): array
    {
        return [
            'dia_semana' => 'integer',
            'activo' => 'boolean',
        ];
    }
}
