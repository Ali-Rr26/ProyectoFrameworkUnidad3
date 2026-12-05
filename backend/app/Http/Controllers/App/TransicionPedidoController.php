<?php

namespace App\Http\Controllers\App;

use App\Enums\EstadoPedido;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pedidos\ActualizarEstadoPedidoRequest;
use App\Http\Requests\Pedidos\AsignarRepartidorRequest;
use App\Http\Requests\Pedidos\MotivoRequest;
use App\Http\Resources\PedidoResource;
use App\Models\Pedido;
use App\Models\User;
use App\Services\Pedidos\PedidoService;
use Illuminate\Http\Request;

/**
 * Transiciones del pedido por el personal (spec §1.3). La Policy decide quién; el
 * servicio valida la transición (409 si no está permitida).
 */
class TransicionPedidoController extends Controller
{
    public function __construct(private readonly PedidoService $pedidos) {}

    /** Solo efectivo: tarjeta y transferencia se confirman al aprobarse el pago. */
    public function confirmar(Request $request, Pedido $pedido): PedidoResource
    {
        $this->authorize('procesar', $pedido);

        return $this->respuesta($this->pedidos->aceptarEfectivo($pedido, $this->actor($request)));
    }

    public function preparar(Request $request, Pedido $pedido): PedidoResource
    {
        $this->authorize('procesar', $pedido);

        return $this->respuesta($this->pedidos->preparar($pedido, $this->actor($request)));
    }

    public function listo(Request $request, Pedido $pedido): PedidoResource
    {
        $this->authorize('procesar', $pedido);

        return $this->respuesta($this->pedidos->marcarListo($pedido, $this->actor($request)));
    }

    /** Domicilio: el Operador asigna el repartidor (misma empresa). */
    public function asignarRepartidor(AsignarRepartidorRequest $request, Pedido $pedido): PedidoResource
    {
        return $this->respuesta($this->pedidos->asignarRepartidor($pedido, $request->repartidor(), $this->actor($request)));
    }

    /** Domicilio: sale con el repartidor (Operador o el repartidor asignado). */
    public function enCamino(Request $request, Pedido $pedido): PedidoResource
    {
        $this->authorize('entregar', $pedido);

        return $this->respuesta($this->pedidos->enviar($pedido, $this->actor($request)));
    }

    public function entregar(Request $request, Pedido $pedido): PedidoResource
    {
        $this->authorize('entregar', $pedido);

        return $this->respuesta($this->pedidos->entregar($pedido, $this->actor($request)));
    }

    public function cancelar(MotivoRequest $request, Pedido $pedido): PedidoResource
    {
        return $this->respuesta($this->pedidos->cancelar($pedido, $this->actor($request), $request->motivo()));
    }

    public function anular(MotivoRequest $request, Pedido $pedido): PedidoResource
    {
        return $this->respuesta($this->pedidos->anular($pedido, $this->actor($request), (string) $request->motivo()));
    }

    /** PUT /pedidos/{pedido}/estado: misma lógica que las rutas por acción, destino en el cuerpo. */
    public function actualizar(ActualizarEstadoPedidoRequest $request, Pedido $pedido): PedidoResource
    {
        $actor = $this->actor($request);

        return $this->respuesta(match ($request->destino()) {
            EstadoPedido::Confirmado => $this->pedidos->aceptarEfectivo($pedido, $actor),
            EstadoPedido::EnPreparacion => $this->pedidos->preparar($pedido, $actor),
            EstadoPedido::Listo => $this->pedidos->marcarListo($pedido, $actor),
            EstadoPedido::EnCamino => $this->pedidos->enviar($pedido, $actor),
            EstadoPedido::Entregado => $this->pedidos->entregar($pedido, $actor),
            EstadoPedido::Cancelado => $this->pedidos->cancelar($pedido, $actor, $request->motivo()),
            EstadoPedido::Anulado => $this->pedidos->anular($pedido, $actor, (string) $request->motivo()),
            EstadoPedido::Pendiente => throw new \LogicException('La validación excluye «pendiente».'),
        });
    }

    private function actor(Request $request): User
    {
        /** @var User */
        return $request->user();
    }

    private function respuesta(Pedido $pedido): PedidoResource
    {
        return new PedidoResource($pedido->load(['cliente', 'items.producto', 'ultimoPago', 'historial', 'repartidor']));
    }
}
