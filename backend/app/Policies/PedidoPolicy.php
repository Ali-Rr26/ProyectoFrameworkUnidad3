<?php

namespace App\Policies;

use App\Enums\EstadoPedido;
use App\Enums\Permiso;
use App\Models\Pedido;
use App\Models\User;
use App\Policies\Concerns\VerificaEmpresa;
use Illuminate\Auth\Access\Response;

/**
 * Permisos sobre pedidos (spec §4.9.3–4.9.5). La Policy valida el permiso y la
 * pertenencia; la transición la valida PedidoService. Ajeno → 404.
 */
class PedidoPolicy
{
    use VerificaEmpresa;

    public function create(User $actor): bool
    {
        return $actor->tienePermiso(Permiso::PedidosCrear);
    }

    // ── Cliente: solo lo propio ──────────────────────────────────────────────

    public function verPropio(User $actor, Pedido $pedido): Response
    {
        return $pedido->esDe($actor) && $actor->tienePermiso(Permiso::PedidosVerPropios)
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function cancelarPropio(User $actor, Pedido $pedido): Response
    {
        return $this->verPropio($actor, $pedido)->allowed()
            ? $this->permitirSi($actor->tienePermiso(Permiso::PedidosCancelarPropios))
            : Response::denyAsNotFound();
    }

    public function pagar(User $actor, Pedido $pedido): Response
    {
        return $this->verPropio($actor, $pedido);
    }

    // ── Personal: dentro de su empresa ───────────────────────────────────────

    /** El Repartidor lista solo los suyos (filtro en el controlador). */
    public function viewAny(User $actor): bool
    {
        return $actor->tienePermiso(Permiso::PedidosVerTodos) || $actor->tienePermiso(Permiso::PedidosRepartir);
    }

    public function view(User $actor, Pedido $pedido): Response
    {
        return $this->deLaEmpresa($pedido) ?? ($actor->tienePermiso(Permiso::PedidosVerTodos) ? Response::allow() : $this->asignado($actor, $pedido));
    }

    /** Marcar en camino o entregado: el personal que procesa o el repartidor asignado. */
    public function entregar(User $actor, Pedido $pedido): Response
    {
        return $this->deLaEmpresa($pedido) ?? ($actor->tienePermiso(Permiso::PedidosProcesar) ? Response::allow() : $this->asignado($actor, $pedido));
    }

    /** Confirmar (efectivo), preparar, marcar listo y entregar. */
    public function procesar(User $actor, Pedido $pedido): Response
    {
        return $this->deLaEmpresa($pedido) ?? $this->permitirSi($actor->tienePermiso(Permiso::PedidosProcesar));
    }

    /** Pendiente: Operador; confirmado o en preparación: Supervisor (spec §1.3). */
    public function cancelar(User $actor, Pedido $pedido): Response
    {
        $permiso = $pedido->estado === EstadoPedido::Pendiente ? Permiso::PedidosProcesar : Permiso::PedidosCancelarConfirmados;

        return $this->deLaEmpresa($pedido) ?? $this->permitirSi($actor->tienePermiso($permiso));
    }

    public function anular(User $actor, Pedido $pedido): Response
    {
        return $this->deLaEmpresa($pedido) ?? $this->permitirSi($actor->tienePermiso(Permiso::PedidosAnular));
    }

    /** Un pedido no asignado no existe para el repartidor (404). */
    private function asignado(User $actor, Pedido $pedido): Response
    {
        if (! $actor->tienePermiso(Permiso::PedidosRepartir)) {
            return Response::deny();
        }

        return $pedido->asignadoA($actor) ? Response::allow() : Response::denyAsNotFound();
    }
}
