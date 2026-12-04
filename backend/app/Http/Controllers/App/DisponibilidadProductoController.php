<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Http\Requests\Catalogo\DisponibilidadProductoRequest;
use App\Http\Resources\ProductoResource;
use App\Models\Producto;
use App\Services\Catalogo\InventarioService;

class DisponibilidadProductoController extends Controller
{
    public function __invoke(DisponibilidadProductoRequest $request, Producto $producto, InventarioService $inventario): ProductoResource
    {
        return new ProductoResource($inventario->ajustar($producto, $request->validated(), $request->user())->load('categoria'));
    }
}
