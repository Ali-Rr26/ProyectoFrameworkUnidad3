<?php

namespace App\Http\Controllers\Cliente;

use App\Exceptions\OperacionNoPermitidaException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Envios\DireccionRequest;
use App\Http\Resources\DireccionResource;
use App\Models\Direccion;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/** Libreta de direcciones del cliente; nadie más la ve (otro cliente → 404). */
class DireccionController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return DireccionResource::collection($this->cliente($request)->direcciones()->orderBy('alias')->get());
    }

    public function store(DireccionRequest $request): JsonResponse
    {
        $cliente = $this->cliente($request);

        if ($cliente->direcciones()->count() >= DireccionRequest::MAXIMO) {
            throw new OperacionNoPermitidaException('Puede guardar hasta '.DireccionRequest::MAXIMO.' direcciones.');
        }

        return (new DireccionResource($cliente->direcciones()->create($request->validated())))->response()->setStatusCode(201);
    }

    public function update(DireccionRequest $request, Direccion $direccion): DireccionResource
    {
        $direccion->update($request->validated());

        return new DireccionResource($direccion);
    }

    /** Los pedidos guardan su copia: borrar la dirección no los altera. */
    public function destroy(Request $request, Direccion $direccion): Response
    {
        abort_unless($direccion->user_id === $this->cliente($request)->id, 404);
        $direccion->delete();

        return response()->noContent();
    }

    private function cliente(Request $request): User
    {
        /** @var User */
        return $request->user();
    }
}
