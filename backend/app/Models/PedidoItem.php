<?php

namespace App\Models;

use App\Models\Concerns\BelongsToEmpresa;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Línea del pedido. El subtotal no se guarda: se deriva de cantidad × precio (3FN).
 *
 * @property string $precio_unitario
 */
#[Fillable(['producto_id', 'cantidad', 'precio_unitario'])]
class PedidoItem extends Model
{
    use BelongsToEmpresa;

    protected function casts(): array
    {
        return ['cantidad' => 'integer', 'precio_unitario' => 'decimal:2'];
    }

    /** @return BelongsTo<Pedido, $this> */
    public function pedido(): BelongsTo
    {
        return $this->belongsTo(Pedido::class);
    }

    /** @return BelongsTo<Producto, $this> */
    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }

    public function subtotal(): string
    {
        return bcmul($this->precio_unitario, (string) $this->cantidad, 2);
    }
}
