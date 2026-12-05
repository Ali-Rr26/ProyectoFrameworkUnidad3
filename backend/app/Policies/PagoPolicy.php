<?php

namespace App\Policies;

use App\Enums\Permiso;
use App\Models\Pago;
use App\Models\User;
use App\Policies\Concerns\VerificaEmpresa;
use Illuminate\Auth\Access\Response;

/** Verificación de pagos y descarga de comprobantes (spec §1.5, §4.9.3). */
class PagoPolicy
{
    use VerificaEmpresa;

    public function viewAny(User $actor): bool
    {
        return $actor->tienePermiso(Permiso::PagosVerificar);
    }

    public function verificar(User $actor, Pago $pago): Response
    {
        return $this->deLaEmpresa($pago) ?? $this->permitirSi($actor->tienePermiso(Permiso::PagosVerificar));
    }

    /** Confirmar la devolución de un pago por reembolsar: Supervisor (spec §4.9.3). */
    public function reembolsar(User $actor, Pago $pago): Response
    {
        return $this->deLaEmpresa($pago) ?? $this->permitirSi($actor->tienePermiso(Permiso::PagosReembolsar));
    }

    /** Personal de la empresa que ve pedidos o verifica pagos. */
    public function verComprobante(User $actor, Pago $pago): Response
    {
        return $this->deLaEmpresa($pago) ?? $this->permitirSi(
            $actor->tienePermiso(Permiso::PagosVerificar) || $actor->tienePermiso(Permiso::PedidosVerTodos),
        );
    }

    /** Dueño del pedido; ajeno → 404 (spec §4.9.5). */
    public function verComprobantePropio(User $actor, Pago $pago): Response
    {
        return $pago->pedido()->where('user_id', $actor->id)->exists()
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
