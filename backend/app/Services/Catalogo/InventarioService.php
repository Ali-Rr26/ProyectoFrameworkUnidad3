<?php

namespace App\Services\Catalogo;

use App\Events\AccionAuditable;
use App\Models\Producto;
use App\Models\User;

/**
 * Disponibilidad del día (Supervisor, spec §4.9.2 punto 5). Único punto que cambia el
 * stock: en la Fase 4 PedidoService llamará aquí para descontar y devolver.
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
}
