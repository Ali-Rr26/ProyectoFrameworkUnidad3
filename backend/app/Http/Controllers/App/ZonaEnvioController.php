<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Http\Requests\Envios\ZonaEnvioRequest;
use App\Http\Resources\ZonaEnvioResource;
use App\Models\ZonaEnvio;
use App\Support\EmpresaActual;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Zonas de envío y su recargo (Administrador). Sin borrado: una zona usada en pedidos se
 * desactiva (`activa: false`) para conservar el historial.
 */
class ZonaEnvioController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $this->authorize('viewAny', ZonaEnvio::class);

        return ZonaEnvioResource::collection(ZonaEnvio::query()->orderBy('nombre')->get());
    }

    public function store(ZonaEnvioRequest $request, EmpresaActual $empresaActual): JsonResponse
    {
        $zona = new ZonaEnvio($request->validated());
        $zona->empresa()->associate($empresaActual->obtener())->save();

        return (new ZonaEnvioResource($zona))->response()->setStatusCode(201);
    }

    public function show(ZonaEnvio $zona): ZonaEnvioResource
    {
        $this->authorize('view', $zona);

        return new ZonaEnvioResource($zona);
    }

    public function update(ZonaEnvioRequest $request, ZonaEnvio $zona): ZonaEnvioResource
    {
        $zona->update($request->validated());

        return new ZonaEnvioResource($zona);
    }
}
