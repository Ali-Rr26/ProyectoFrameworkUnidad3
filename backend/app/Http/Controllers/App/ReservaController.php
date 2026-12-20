<?php

namespace App\Http\Controllers\App;

use App\Enums\EstadoReserva;
use App\Http\Controllers\Controller;
use App\Http\Requests\Reservas\AprobarReservaRequest;
use App\Http\Requests\Reservas\MotivoReservaRequest;
use App\Http\Resources\MesaResource;
use App\Http\Resources\ReservaResource;
use App\Models\Reserva;
use App\Models\User;
use App\Services\Reservas\ReservaService;
use App\Support\EmpresaActual;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

/**
 * Reservas de la empresa: Operador (check-in, completar, no asistió, cancelar) y
 * Supervisor (aprobar o rechazar grupos grandes). La Policy decide quién.
 */
class ReservaController extends Controller
{
    private const RELACIONES = ['cliente', 'asignaciones.mesa', 'historial'];

    public function __construct(private readonly ReservaService $reservas) {}

    public function index(Request $request, EmpresaActual $empresaActual): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Reserva::class);

        $filtros = $request->validate([
            'estado' => ['sometimes', Rule::enum(EstadoReserva::class)],
            'fecha' => ['sometimes', 'date_format:Y-m-d'],
        ]);
        $zona = $empresaActual->obtener()->zona_horaria;

        $reservas = Reserva::query()
            ->with(['cliente', 'asignaciones.mesa'])
            ->when($filtros['estado'] ?? null, fn ($q, string $estado) => $q->where('estado', $estado))
            ->when($filtros['fecha'] ?? null, function ($q, string $fecha) use ($zona) {
                $dia = CarbonImmutable::parse($fecha, $zona);

                return $q->where('inicio', '>=', $dia->startOfDay()->utc())->where('inicio', '<', $dia->addDay()->startOfDay()->utc());
            })
            ->orderBy('inicio')->orderBy('id')
            ->paginate($this->porPagina($request));

        return ReservaResource::collection($reservas);
    }

    public function show(Reserva $reserva): ReservaResource
    {
        $this->authorize('view', $reserva);

        return $this->respuesta($reserva);
    }

    /** Mesas libres en la franja de la reserva, para elegir al aprobarla. */
    public function mesasDisponibles(Reserva $reserva): AnonymousResourceCollection
    {
        $this->authorize('aprobar', $reserva);

        return MesaResource::collection($this->reservas->mesasDisponiblesPara($reserva));
    }

    public function aprobar(AprobarReservaRequest $request, Reserva $reserva): ReservaResource
    {
        return $this->respuesta($this->reservas->aprobar($reserva, $request->mesas(), $this->actor($request)));
    }

    public function rechazar(MotivoReservaRequest $request, Reserva $reserva): ReservaResource
    {
        return $this->respuesta($this->reservas->rechazar($reserva, $this->actor($request), $request->motivo()));
    }

    public function checkin(Request $request, Reserva $reserva): ReservaResource
    {
        $this->authorize('gestionar', $reserva);

        return $this->respuesta($this->reservas->checkin($reserva, $this->actor($request)));
    }

    public function completar(Request $request, Reserva $reserva): ReservaResource
    {
        $this->authorize('gestionar', $reserva);

        return $this->respuesta($this->reservas->completar($reserva, $this->actor($request)));
    }

    public function noAsistio(Request $request, Reserva $reserva): ReservaResource
    {
        $this->authorize('gestionar', $reserva);

        return $this->respuesta($this->reservas->marcarNoAsistio($reserva, $this->actor($request)));
    }

    public function cancelar(MotivoReservaRequest $request, Reserva $reserva): ReservaResource
    {
        return $this->respuesta($this->reservas->cancelar($reserva, $this->actor($request), $request->motivo()));
    }

    private function actor(Request $request): User
    {
        /** @var User */
        return $request->user();
    }

    private function respuesta(Reserva $reserva): ReservaResource
    {
        return new ReservaResource($reserva->load(self::RELACIONES));
    }
}
