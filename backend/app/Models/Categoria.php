<?php

namespace App\Models;

use App\Models\Concerns\BelongsToEmpresa;
use App\Models\Concerns\TieneUuid;
use Database\Factories\CategoriaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nombre', 'slug', 'orden', 'activa'])]
class Categoria extends Model
{
    /** @use HasFactory<CategoriaFactory> */
    use BelongsToEmpresa, HasFactory, TieneUuid;

    protected function casts(): array
    {
        return ['orden' => 'integer', 'activa' => 'boolean'];
    }

    /** @return HasMany<Producto, $this> */
    public function productos(): HasMany
    {
        return $this->hasMany(Producto::class);
    }
}
