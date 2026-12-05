<?php

namespace App\Models;

use App\Models\Concerns\BelongsToEmpresa;
use App\Models\Concerns\TieneUuid;
use Database\Factories\MesaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['numero', 'capacidad', 'zona', 'activa'])]
class Mesa extends Model
{
    /** @use HasFactory<MesaFactory> */
    use BelongsToEmpresa, HasFactory, TieneUuid;

    protected function casts(): array
    {
        return ['numero' => 'integer', 'capacidad' => 'integer', 'activa' => 'boolean'];
    }

    /** @return HasMany<BloqueoMesa, $this> */
    public function bloqueos(): HasMany
    {
        return $this->hasMany(BloqueoMesa::class);
    }

    /** @return HasMany<ReservaMesa, $this> */
    public function asignaciones(): HasMany
    {
        return $this->hasMany(ReservaMesa::class);
    }
}
