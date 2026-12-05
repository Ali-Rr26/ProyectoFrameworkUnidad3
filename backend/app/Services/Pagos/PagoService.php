<?php

namespace App\Services\Pagos;

use App\Enums\EstadoPago;
use App\Enums\MetodoPago;
use App\Events\AccionAuditable;
use App\Events\PagoRechazado;
use App\Events\PagoReembolsado;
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
     * Cancelación o anulación (dentro de la transacción del pedido). Devuelve la situación
     * del dinero para avisar al cliente, o null si no se había cobrado nada:
     * - pendiente → rechazado, sin correo de pago (nada se cobró);
     * - en revisión → sigue en revisión: el Operador verifica y, si el dinero llegó,
     *   pasa a `por_reembolsar` (CobroService::verificarTransferencia);
     * - aprobado → `por_reembolsar`; la tarjeta se devuelve por la pasarela tras el commit
     *   y lo demás lo confirma un Supervisor (`pagos.reembolsar`).
     */
    public function liberar(Pedido $pedido, ?User $actor, string $motivo): ?EstadoPago
    {
        $pago = $pedido->pagoVigente()->lockForUpdate()->first();

        if ($pago === null) {
            return null;
        }

        if ($pago->estado === EstadoPago::Pendiente) {
            $this->cambiarEstado($pago, EstadoPago::Rechazado, $actor, $motivo, avisarRechazo: false);

            return null;
        }

        return match ($pago->estado) {
            EstadoPago::EnRevision => EstadoPago::EnRevision,
            EstadoPago::Aprobado => $this->aReembolsar($pago, $actor, $motivo)->estado,
            default => null,
        };
    }

    /** Pago cobrado de un pedido cancelado: queda pendiente de devolución. */
    public function aReembolsar(Pago $pago, ?User $actor, string $motivo): Pago
    {
        $this->cambiarEstado($pago, EstadoPago::PorReembolsar, $actor, $motivo);

        if ($pago->metodo === MetodoPago::Tarjeta) {
            // Pasarela externa: después del commit, nunca dentro de la transacción. Si la
            // pasarela falla, el pago queda por reembolsar para que lo resuelva un Supervisor.
            DB::afterCommit(function () use ($pago): void {
                $resultado = $this->pasarela->reembolsar((string) $pago->referencia, $pago->monto);

                if ($resultado->aprobado) {
                    $this->completarReembolso($pago, null, "Reembolso en tarjeta {$resultado->referencia}.");
                } else {
                    Log::warning('Reembolso rechazado por la pasarela.', ['pago' => $pago->uuid]);
                }
            });
        }

        return $pago;
    }

    /** Devolución hecha (pasarela o Supervisor): `por_reembolsar` → `reembolsado`. */
    public function completarReembolso(Pago $pago, ?User $actor, ?string $detalle): Pago
    {
        return DB::transaction(function () use ($pago, $actor, $detalle): Pago {
            $pago = Pago::query()->whereKey($pago->id)->lockForUpdate()->firstOrFail();

            if ($pago->estado !== EstadoPago::PorReembolsar) {
                throw new OperacionNoPermitidaException('El pago no tiene un reembolso pendiente.');
            }

            $this->cambiarEstado($pago, EstadoPago::Reembolsado, $actor, $detalle ?? 'Reembolso confirmado.');
            event(new PagoReembolsado($pago));

            if ($actor !== null) {
                event(new AccionAuditable('pago_reembolsado', $actor, $pago, null, [
                    'monto' => $pago->monto, 'metodo' => $pago->metodo->value, 'detalle' => $detalle,
                ], $pago->empresa_id));
            }

            return $pago;
        });
    }
}
