<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Http\Requests\Catalogo\CategoriaRequest;
use App\Http\Resources\CategoriaResource;
use App\Models\Categoria;
use App\Services\Catalogo\CatalogoService;
use App\Support\EmpresaActual;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class CategoriaController extends Controller
{
    public function __construct(private readonly CatalogoService $catalogo, private readonly EmpresaActual $empresaActual) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Categoria::class);

        return CategoriaResource::collection(
            Categoria::query()->withCount('productos')->orderBy('orden')->orderBy('nombre')->paginate($this->porPagina($request)),
        );
    }

    public function store(CategoriaRequest $request): JsonResponse
    {
        $categoria = $this->catalogo->crearCategoria($this->empresaActual->obtener(), $request->validated());

        return (new CategoriaResource($categoria))->response()->setStatusCode(201);
    }

    public function show(Categoria $categoria): CategoriaResource
    {
        $this->authorize('view', $categoria);

        return new CategoriaResource($categoria->loadCount('productos'));
    }

    public function update(CategoriaRequest $request, Categoria $categoria): CategoriaResource
    {
        return new CategoriaResource($this->catalogo->actualizarCategoria($categoria, $request->validated()));
    }

    public function destroy(Categoria $categoria): Response
    {
        $this->authorize('delete', $categoria);
        $this->catalogo->eliminarCategoria($categoria);

        return response()->noContent();
    }
}
