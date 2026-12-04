<?php

namespace App\Services\Catalogo;

use App\Events\AccionAuditable;
use App\Exceptions\ProductoNoDisponibleException;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Único punto que cambia el stock y la disponibilidad: ajustes del Supervisor
 * (spec §4.9.2 punto 5) y movimientos de los pedidos (spec §1.3).
 */
class InventarioService
{
    /** @param  array{disponible?: bool, stock?: int|null}  $datos */
    public function ajustar(Producto $producto, array $datos, User $actor): Producto
    {
        $antes = $producto->only(['disponible', 'stock']);
        $producto->update($datos);

        if ($producto->wasChanged()) {
            event(new AccionAuditable('disponibilidad_ajustada', $actor, $producto, $antes, $producto->only(['disponible', 'stock']), $producto->empresa_id));
        }

        return $producto;
    }

    /**
     * Verifica y descuenta. `$producto` debe venir bloqueado con lockForUpdate() dentro
     * de la transacción del pedido; sin control de stock (null) solo exige disponibilidad.
     */
    public function descontar(Producto $producto, int $cantidad): void
    {
        if (! $producto->disponible) {
            throw ProductoNoDisponibleException::agotado($producto);
        }

        if ($producto->stock === null) {
            return;
        }

        if ($producto->stock < $cantidad) {
            throw ProductoNoDisponibleException::sinStock($producto);
        }

        $producto->decrement('stock', $cantidad);
    }

    /** Devuelve al stock las cantidades del pedido (cancelación o anulación). */
    public function devolver(Pedido $pedido): void
    {
        foreach ($pedido->items()->get(['producto_id', 'cantidad']) as $item) {
            Producto::query()->whereKey($item->producto_id)->whereNotNull('stock')
                ->update(['stock' => DB::raw('stock + '.(int) $item->cantidad)]);
        }
    }
}
