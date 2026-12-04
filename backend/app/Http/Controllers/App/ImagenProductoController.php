<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Http\Requests\Catalogo\ImagenProductoRequest;
use App\Http\Resources\ProductoResource;
use App\Models\Producto;
use App\Services\Catalogo\CatalogoService;

class ImagenProductoController extends Controller
{
    public function __construct(private readonly CatalogoService $catalogo) {}

    public function store(ImagenProductoRequest $request, Producto $producto): ProductoResource
    {
        return new ProductoResource($this->catalogo->guardarImagen($producto, $request->file('imagen'))->load('categoria'));
    }

    public function destroy(Producto $producto): ProductoResource
    {
        $this->authorize('update', $producto);

        return new ProductoResource($this->catalogo->eliminarImagen($producto)->load('categoria'));
    }
}
