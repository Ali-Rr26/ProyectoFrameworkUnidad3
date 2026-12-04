<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Http\Requests\Catalogo\ProductoRequest;
use App\Http\Resources\ProductoResource;
use App\Models\Producto;
use App\Services\Catalogo\CatalogoService;
use App\Services\Catalogo\ProductoQuery;
use App\Support\EmpresaActual;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class ProductoController extends Controller
{
    public function __construct(private readonly CatalogoService $catalogo, private readonly EmpresaActual $empresaActual) {}

    public function index(Request $request, ProductoQuery $productos): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Producto::class);

        return ProductoResource::collection($productos->listar($request, soloVisibles: false)->paginate($this->porPagina($request)));
    }

    public function store(ProductoRequest $request): JsonResponse
    {
        $producto = $this->catalogo->crearProducto($this->empresaActual->obtener(), $request->datos());

        return (new ProductoResource($producto->load('categoria')))->response()->setStatusCode(201);
    }

    public function show(Producto $producto): ProductoResource
    {
        $this->authorize('view', $producto);

        return new ProductoResource($producto->load('categoria'));
    }

    public function update(ProductoRequest $request, Producto $producto): ProductoResource
    {
        return new ProductoResource($this->catalogo->actualizarProducto($producto, $request->datos(), $request->user())->load('categoria'));
    }

    public function destroy(Producto $producto): Response
    {
        $this->authorize('delete', $producto);
        $this->catalogo->eliminarProducto($producto);

        return response()->noContent();
    }
}
