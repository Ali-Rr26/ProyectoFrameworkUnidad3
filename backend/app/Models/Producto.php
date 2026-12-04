<?php

namespace App\Models;

use App\Models\Concerns\BelongsToEmpresa;
use App\Models\Concerns\TieneUuid;
use Database\Factories\ProductoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['categoria_id', 'nombre', 'slug', 'descripcion', 'precio', 'imagen_path', 'stock', 'disponible'])]
class Producto extends Model
{
    /** @use HasFactory<ProductoFactory> */
    use BelongsToEmpresa, HasFactory, TieneUuid;

    protected function casts(): array
    {
        return [
            'precio' => 'decimal:2',
            'stock' => 'integer',
            'disponible' => 'boolean',
        ];
    }

    /** @return BelongsTo<Categoria, $this> */
    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class);
    }

    /** Se puede pedir: marcado disponible y, si controla stock, con existencias. */
    /** @return HasMany<PedidoItem, $this> */
    public function pedidoItems(): HasMany
    {
        return $this->hasMany(PedidoItem::class);
    }

    public function estaDisponible(): bool
    {
        return $this->disponible && ($this->stock === null || $this->stock > 0);
    }
}
