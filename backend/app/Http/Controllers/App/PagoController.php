<?php

namespace App\Http\Controllers\App;

use App\Enums\EstadoPago;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pedidos\MotivoRequest;
use App\Http\Resources\PagoResource;
use App\Models\Pago;
use App\Models\User;
use App\Services\Pagos\CobroService;
use App\Services\Pagos\PagoService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/** Verificación de transferencias (Operador) y confirmación de reembolsos (Supervisor). */
class PagoController extends Controller
{
    public function __construct(private readonly CobroService $cobros) {}

    /** Por defecto, la cola de transferencias en revisión (las más antiguas primero). */
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Pago::class);

        $estado = $request->validate(['estado' => ['sometimes', Rule::enum(EstadoPago::class)]])['estado'] ?? EstadoPago::EnRevision->value;

        return PagoResource::collection(
            Pago::query()->with('pedido')->where('estado', $estado)->oldest()->oldest('id')->paginate($this->porPagina($request)),
        );
    }

    public function aprobar(Request $request, Pago $pago): PagoResource
    {
        $this->authorize('verificar', $pago);
        /** @var User $user */
        $user = $request->user();

        return new PagoResource($this->cobros->verificarTransferencia($pago, true, $user, null)->load('pedido'));
    }

    public function rechazar(MotivoRequest $request, Pago $pago): PagoResource
    {
        /** @var User $user */
        $user = $request->user();

        return new PagoResource($this->cobros->verificarTransferencia($pago, false, $user, $request->motivo())->load(['pedido', 'historial']));
    }

    /** Supervisor: confirma que devolvió el dinero (transferencia, efectivo o tarjeta fallida). */
    public function reembolsar(MotivoRequest $request, Pago $pago, PagoService $pagos): PagoResource
    {
        /** @var User $user */
        $user = $request->user();

        return new PagoResource($pagos->completarReembolso($pago, $user, $request->motivo())->load(['pedido', 'historial']));
    }

    public function comprobante(Pago $pago): BinaryFileResponse
    {
        $this->authorize('verComprobante', $pago);

        return response()->file($this->cobros->rutaComprobante($pago) ?? throw new NotFoundHttpException);
    }
}
