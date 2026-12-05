<?php

namespace App\Http\Controllers\App;

use App\Exceptions\OperacionNoPermitidaException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Mesas\MesaRequest;
use App\Http\Resources\MesaResource;
use App\Models\Mesa;
use App\Support\EmpresaActual;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/** CRUD de mesas (Administrador); sin reglas de negocio propias, sin servicio. */
class MesaController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Mesa::class);

        return MesaResource::collection(Mesa::query()->orderBy('numero')->paginate($this->porPagina($request)));
    }

    public function store(MesaRequest $request, EmpresaActual $empresaActual): JsonResponse
    {
        $mesa = $empresaActual->obtener()->mesas()->create($request->validated());

        return (new MesaResource($mesa))->response()->setStatusCode(201);
    }

    public function show(Mesa $mesa): MesaResource
    {
        $this->authorize('view', $mesa);

        return new MesaResource($mesa);
    }

    public function update(MesaRequest $request, Mesa $mesa): MesaResource
    {
        $mesa->update($request->validated());

        return new MesaResource($mesa);
    }

    public function destroy(Mesa $mesa): Response
    {
        $this->authorize('delete', $mesa);

        if ($mesa->asignaciones()->exists()) {
            throw new OperacionNoPermitidaException('La mesa tiene reservas: desactívela en lugar de eliminarla.');
        }
        $mesa->delete();

        return response()->noContent();
    }
}
