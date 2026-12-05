<?php

namespace App\Http\Controllers\Cliente;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pedidos\ComprobanteRequest;
use App\Http\Requests\Pedidos\PagoTarjetaRequest;
use App\Http\Resources\PagoResource;
use App\Models\Pago;
use App\Models\Pedido;
use App\Models\User;
use App\Services\Pagos\CobroService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Pago del pedido propio. Tarjeta rechazada no es un error HTTP: responde 200 con el
 * pago `rechazado` y su motivo, y el cliente puede reintentar (spec §1.5).
 */
class PagoController extends Controller
{
    public function __construct(private readonly CobroService $cobros) {}

    public function tarjeta(PagoTarjetaRequest $request, Pedido $pedido): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $pago = $this->cobros->pagarConTarjeta($pedido, $request->tarjeta(), $request->idempotencyKey(), $user);

        return (new PagoResource($pago->load(['historial', 'pedido'])))->response();
    }

    public function comprobante(ComprobanteRequest $request, Pedido $pedido): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $pago = $this->cobros->subirComprobante($pedido, $request->file('comprobante'), $user);

        return (new PagoResource($pago->load('pedido')))->response()->setStatusCode(201);
    }

    public function descargarComprobante(Pago $pago): BinaryFileResponse
    {
        $this->authorize('verComprobantePropio', $pago);

        return response()->file($this->cobros->rutaComprobante($pago) ?? throw new NotFoundHttpException);
    }
}
