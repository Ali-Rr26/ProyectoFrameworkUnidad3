<?php

namespace App\Http\Controllers\App;

use App\Enums\Permiso;
use App\Http\Controllers\Controller;
use App\Http\Requests\Horario\CierreEspecialRequest;
use App\Http\Resources\CierreEspecialResource;
use App\Models\CierreEspecial;
use App\Services\Horario\HorarioService;
use App\Support\EmpresaActual;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/** Días de cierre (feriados) de la empresa actual. */
class CierreEspecialController extends Controller
{
    public function __construct(private readonly HorarioService $horario) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize(Permiso::CatalogoVer->value);

        return CierreEspecialResource::collection(
            CierreEspecial::query()->whereDate('fecha', '>=', today())->orderBy('fecha')->paginate($this->porPagina($request)),
        );
    }

    public function store(CierreEspecialRequest $request, EmpresaActual $empresaActual): JsonResponse
    {
        $cierre = $this->horario->agregarCierre($empresaActual->obtener(), $request->validated(), $request->user());

        return (new CierreEspecialResource($cierre))->response()->setStatusCode(201);
    }

    public function destroy(Request $request, CierreEspecial $cierre): Response
    {
        $this->authorize('delete', $cierre);
        $this->horario->eliminarCierre($cierre, $request->user());

        return response()->noContent();
    }
}
