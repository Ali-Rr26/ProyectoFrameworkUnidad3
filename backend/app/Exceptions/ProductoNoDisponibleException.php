<?php

namespace App\Exceptions;

use App\Enums\CodigoError;
use App\Models\Producto;

/** Producto agotado, sin stock suficiente o inexistente al crear un pedido → 409. */
class ProductoNoDisponibleException extends DominioException
{
    public function __construct(string $message, private readonly CodigoError $codigo)
    {
        parent::__construct($message);
    }

    public static function agotado(Producto $producto): self
    {
        return new self("«{$producto->nombre}» no está disponible en este momento.", CodigoError::ProductoNoDisponible);
    }

    public static function sinStock(Producto $producto): self
    {
        return new self("No hay stock suficiente de «{$producto->nombre}». Disponibles: {$producto->stock}.", CodigoError::StockInsuficiente);
    }

    public function status(): int
    {
        return 409;
    }

    public function codigo(): CodigoError
    {
        return $this->codigo;
    }
}
