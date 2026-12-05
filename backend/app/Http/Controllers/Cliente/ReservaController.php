<?php

namespace App\Http\Controllers\Cliente;

use App\Http\Controllers\Controller;
use App\Http\Requests\Reservas\StoreReservaRequest;
use App\Http\Resources\ReservaResource;
use App\Models\Empresa;
use App\Models\Reserva;
use App\Models\User;
use App\Services\Reservas\ReservaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** Reservas del cliente en cualquier cafetería (spec §1.3 «Reserva»). */
class ReservaController extends Controller
{
    private const RELACIONES = ['empresa', 'asignaciones.mesa'];

    public function __construct(private readonly ReservaService $reservas) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        return ReservaResource::collection(
            $this->cliente($request)->reservas()->with(self::RELACIONES)
                ->latest('inicio')->latest('id')->paginate($this->porPagina($request)),
        );
    }

    /** 201 confirmada o pendiente de aprobación; 200 si la clave de idempotencia se repite. */
    public function store(StoreReservaRequest $request, Empresa $empresa): JsonResponse
    {
        $reserva = $this->reservas->crear(
            $empresa, $this->cliente($request), $request->inicio(), $request->integer('personas'),
            $request->validated('notas'), $request->idempotencyKey(),
        );

        return (new ReservaResource($reserva->load(self::RELACIONES)))
            ->response()->setStatusCode($reserva->wasRecentlyCreated ? 201 : 200);
    }

    public function show(Reserva $reserva): ReservaResource
    {
        $this->authorize('verPropia', $reserva);

        return new ReservaResource($reserva->load([...self::RELACIONES, 'historial']));
    }

    public function cancelar(Request $request, Reserva $reserva): ReservaResource
    {
        $this->authorize('cancelarPropia', $reserva);

        return new ReservaResource($this->reservas->cancelarPorCliente($reserva, $this->cliente($request))->load([...self::RELACIONES, 'historial']));
    }

    private function cliente(Request $request): User
    {
        /** @var User */
        return $request->user();
    }
}
