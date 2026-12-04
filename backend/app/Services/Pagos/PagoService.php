<?php

namespace App\Services\Pagos;

use App\Enums\EstadoPago;
use App\Enums\MetodoPago;
use App\Events\PagoRechazado;
use App\Exceptions\OperacionNoPermitidaException;
use App\Models\Pago;
use App\Models\Pedido;
use App\Models\User;
use App\Services\Pagos\Pasarela\PasarelaPago;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Estados del pago (spec §1.3 «Pago»). No conoce las reglas del pedido: quien
 * combina pago y pedido es CobroService o PedidoService.
 */
class PagoService
{
    public function __construct(private readonly PasarelaPago $pasarela) {}

    /** Pago inicial del pedido recién creado. */
    public function crearPendiente(Pedido $pedido, MetodoPago $metodo, ?User $actor): Pago
    {
        $pago = $pedido->pagos()->create([
            'empresa_id' => $pedido->empresa_id,
            'metodo' => $metodo,
            'estado' => EstadoPago::Pendiente,
            'monto' => $pedido->total,
        ]);
        $pago->registrarEstado(null, EstadoPago::Pendiente, $actor);

        return $pago;
    }

    /**
     * @param  array<string, mixed>  $datos  referencia, ultimos4, comprobante_path…
     * @param  bool  $avisarRechazo  false al liberar un pago por cancelación: el cliente recibe el correo del pedido, no el de pago rechazado.
     */
    public function cambiarEstado(Pago $pago, EstadoPago $a, ?User $actor, ?string $motivo = null, array $datos = [], bool $avisarRechazo = true): Pago
    {
        $de = $pago->estado;

        if (! $de->puedeTransicionarA($a)) {
            throw new OperacionNoPermitidaException('El pago no admite ese cambio de estado.');
        }

        $pago->update([...$datos, 'estado' => $a]);
        $pago->registrarEstado($de, $a, $actor, $motivo);

        if ($a === EstadoPago::Rechazado && $avisarRechazo) {
            event(new PagoRechazado($pago, $motivo));
        }

        return $pago;
    }

    /** Efectivo: el pago se aprueba al entregar el pedido (spec §1.5). */
    public function registrarEfectivo(Pago $pago, User $actor): Pago
    {
        return $this->cambiarEstado($pago, EstadoPago::Aprobado, $actor, null, ['referencia' => 'EFECTIVO']);
    }

    /**
     * Cancelación o anulación: reembolsa lo cobrado y deja sin efecto lo pendiente.
     * Devuelve true si hubo reembolso. Debe llamarse dentro de la transacción del pedido.
     */
    public function liberar(Pedido $pedido, ?User $actor, string $motivo): bool
    {
        $pago = $pedido->pagoVigente()->lockForUpdate()->first();

        if ($pago === null) {
            return false;
        }

        if ($pago->estado !== EstadoPago::Aprobado) {
            $this->cambiarEstado($pago, EstadoPago::Rechazado, $actor, $motivo, avisarRechazo: false);

            return false;
        }

        $this->cambiarEstado($pago, EstadoPago::Reembolsado, $actor, $motivo);

        if ($pago->metodo === MetodoPago::Tarjeta) {
            // La pasarela es externa: se llama después del commit, nunca dentro de la transacción.
            DB::afterCommit(function () use ($pago): void {
                $resultado = $this->pasarela->reembolsar((string) $pago->referencia, $pago->monto);

                if (! $resultado->aprobado) {
                    Log::warning('Reembolso rechazado por la pasarela.', ['pago' => $pago->uuid]);
                }
            });
        }

        return true;
    }
}
