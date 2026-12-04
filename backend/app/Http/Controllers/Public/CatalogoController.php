<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoriaResource;
use App\Http\Resources\CierreEspecialResource;
use App\Http\Resources\HorarioAtencionResource;
use App\Http\Resources\ProductoResource;
use App\Models\Categoria;
use App\Models\CierreEspecial;
use App\Models\Empresa;
use App\Models\Producto;
use App\Services\Catalogo\CatalogoService;
use App\Services\Catalogo\ProductoQuery;
use App\Services\Horario\HorarioService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Catálogo, horario e imágenes de una empresa activa por `slug` (spec §1.8). La empresa
 * la resuelve ResolveEmpresa y EmpresaScope acota cada consulta.
 */
class CatalogoController extends Controller
{
    /** Categorías activas; pocas por empresa, sin paginar. */
    public function categorias(): AnonymousResourceCollection
    {
        return CategoriaResource::collection(
            Categoria::query()->where('activa', true)->withCount('productos')->orderBy('orden')->orderBy('nombre')->get(),
        );
    }

    public function productos(Request $request, ProductoQuery $productos): AnonymousResourceCollection
    {
        return ProductoResource::collection($productos->listar($request, soloVisibles: true)->paginate($this->porPagina($request)));
    }

    public function horario(Empresa $empresa, HorarioService $horario): JsonResponse
    {
        return response()->json(['data' => [
            'estado' => $horario->estado($empresa),
            'semana' => HorarioAtencionResource::collection($horario->semana($empresa)),
            'cierres' => CierreEspecialResource::collection(
                CierreEspecial::query()->whereDate('fecha', '>=', today())->orderBy('fecha')->limit(30)->get(),
            ),
        ]]);
    }

    public function imagen(Empresa $empresa, Producto $producto, CatalogoService $catalogo): BinaryFileResponse
    {
        $ruta = $catalogo->rutaImagen($producto) ?? throw new NotFoundHttpException;

        // La URL lleva `?v=` con la fecha de cambio: se puede cachear como inmutable.
        return response()->file($ruta, ['Cache-Control' => 'public, max-age=31536000, immutable']);
    }
}
