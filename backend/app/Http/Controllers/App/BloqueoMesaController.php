<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Http\Requests\Mesas\BloqueoMesaRequest;
use App\Http\Resources\BloqueoMesaResource;
use App\Models\BloqueoMesa;
use App\Models\Mesa;
use App\Services\Mesas\MesaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/** Bloqueos de una mesa por franja (Supervisor). */
class BloqueoMesaController extends Controller
{
    public function __construct(private readonly MesaService $mesas) {}

    public function index(Request $request, Mesa $mesa): AnonymousResourceCollection
    {
        $this->authorize('view', $mesa);

        // Solo vigentes o futuros: los pasados no afectan la disponibilidad.
        return BloqueoMesaResource::collection(
            $mesa->bloqueos()->whereRaw('upper(periodo) > now()')->orderByRaw('lower(periodo)')->paginate($this->porPagina($request)),
        );
    }

    public function store(BloqueoMesaRequest $request, Mesa $mesa): JsonResponse
    {
        $bloqueo = $this->mesas->bloquear($mesa, $request->franja(), $request->string('motivo')->value(), $request->user());

        return (new BloqueoMesaResource($bloqueo->setRelation('mesa', $mesa)))->response()->setStatusCode(201);
    }

    public function destroy(Request $request, BloqueoMesa $bloqueo): Response
    {
        $this->authorize('gestionarDisponibilidad', $bloqueo);
        $this->mesas->desbloquear($bloqueo, $request->user());

        return response()->noContent();
    }
}
