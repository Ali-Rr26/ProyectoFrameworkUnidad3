<?php

namespace App\Http\Controllers\Plataforma;

use App\Http\Controllers\Controller;
use App\Http\Requests\Empresas\StoreEmpresaRequest;
use App\Http\Requests\Empresas\UpdateEmpresaRequest;
use App\Http\Resources\EmpresaResource;
use App\Models\Empresa;
use App\Services\Empresas\EmpresaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Arr;

/** Superadmin: empresas de la plataforma (spec §1.8 «Funciones de plataforma»). */
class EmpresaController extends Controller
{
    public function __construct(private readonly EmpresaService $empresas) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Empresa::class);

        $empresas = Empresa::query()
            ->when($request->filled('buscar'), fn ($q) => $q->whereLike('nombre', '%'.$request->string('buscar').'%', caseSensitive: false))
            ->orderBy('nombre')
            ->paginate($this->porPagina($request));

        return EmpresaResource::collection($empresas);
    }

    public function store(StoreEmpresaRequest $request): JsonResponse
    {
        $this->authorize('create', Empresa::class);

        $datos = $request->validated();
        $empresa = $this->empresas->crear(Arr::except($datos, 'administrador'), $datos['administrador'], $request->user());

        return (new EmpresaResource($empresa))->response()->setStatusCode(201);
    }

    public function show(Empresa $empresa): EmpresaResource
    {
        $this->authorize('view', $empresa);

        return new EmpresaResource($empresa);
    }

    public function update(UpdateEmpresaRequest $request, Empresa $empresa): EmpresaResource
    {
        $this->authorize('update', $empresa);

        return new EmpresaResource($this->empresas->actualizar($empresa, $request->validated(), $request->user()));
    }

    public function suspender(Request $request, Empresa $empresa): EmpresaResource
    {
        $this->authorize('update', $empresa);

        return new EmpresaResource($this->empresas->suspender($empresa, $request->user()));
    }

    public function reactivar(Request $request, Empresa $empresa): EmpresaResource
    {
        $this->authorize('update', $empresa);

        return new EmpresaResource($this->empresas->reactivar($empresa, $request->user()));
    }
}
