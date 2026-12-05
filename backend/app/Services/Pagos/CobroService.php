<?php

namespace App\Services\Pagos;

use App\Enums\EstadoPago;
use App\Enums\EstadoPedido;
use App\Enums\MetodoPago;
use App\Exceptions\OperacionNoPermitidaException;
use App\Models\Pago;
use App\Models\Pedido;
use App\Models\User;
use App\Services\Pagos\Pasarela\DatosTarjeta;
use App\Services\Pagos\Pasarela\PasarelaPago;
use App\Services\Pedidos\PedidoService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Cobro de un pedido pendiente: tarjeta por la pasarela, comprobante de transferencia y
 * su verificación. Al aprobarse el pago, el pedido pasa a confirmado (spec §1.3).
 */
class CobroService
{
    /** Disco privado: el comprobante solo se descarga por endpoint autorizado (spec §1.5). */
    private const DISCO = 'local';

    public function __construct(
        private readonly PasarelaPago $pasarela,
        private readonly PagoService $pagos,
        private readonly PedidoService $pedidos,
    ) {}

    public function pagarConTarjeta(Pedido $pedido, DatosTarjeta $tarjeta, string $idempotencyKey, User $cliente): Pago
    {
        $repetido = Pago::query()->where('idempotency_key', $idempotencyKey)->first();

        if ($repetido !== null) {
            return $repetido->pedido_id === $pedido->id
                ? $repetido
                : throw new OperacionNoPermitidaException('La clave de idempotencia ya se usó en otro pago.');
        }

        // 1) Reservar el intento de pago (transacción corta).
        $pago = DB::transaction(fn (): Pago => $this->prepararIntento($pedido, MetodoPago::Tarjeta, $cliente, ['idempotency_key' => $idempotencyKey]));

        // 2) Pasarela externa fuera de toda transacción (reglas/03).
        $resultado = $this->pasarela->cobrar($tarjeta, $pago->monto, $idempotencyKey);

        // 3) Registrar el resultado.
        return DB::transaction(function () use ($pago, $pedido, $resultado, $tarjeta, $cliente): Pago {
            $pago = Pago::query()->whereKey($pago->id)->lockForUpdate()->firstOrFail();
            $datos = ['referencia' => $resultado->referencia, 'ultimos4' => $tarjeta->ultimos4()];

            if (! $resultado->aprobado) {
                return $this->pagos->cambiarEstado($pago, EstadoPago::Rechazado, null, $resultado->motivo, $datos);
            }

            $this->pagos->cambiarEstado($pago, EstadoPago::Aprobado, null, null, $datos);
            $this->pedidos->confirmarPorPago($pedido, $cliente);

            return $pago;
        });
    }

    public function subirComprobante(Pedido $pedido, UploadedFile $archivo, User $cliente): Pago
    {
        $ruta = $archivo->store("empresas/{$pedido->empresa_id}/comprobantes", self::DISCO);

        try {
            return DB::transaction(function () use ($pedido, $cliente, $ruta): Pago {
                $pago = $this->prepararIntento($pedido, MetodoPago::Transferencia, $cliente, []);

                return $this->pagos->cambiarEstado($pago, EstadoPago::EnRevision, $cliente, null, ['comprobante_path' => $ruta]);
            });
        } catch (\Throwable $e) {
            Storage::disk(self::DISCO)->delete($ruta);

            throw $e;
        }
    }

    /**
     * Operador (`pagos.verificar`): aprueba o rechaza una transferencia en revisión. Si el
     * pedido se canceló mientras tanto y el dinero sí llegó, el pago pasa directo a
     * `por_reembolsar` para que un Supervisor confirme la devolución.
     */
    public function verificarTransferencia(Pago $pago, bool $aprobar, User $actor, ?string $motivo): Pago
    {
        return DB::transaction(function () use ($pago, $aprobar, $actor, $motivo): Pago {
            // Mismo orden de bloqueo que cancelar (pedido → pago): sin deadlocks.
            $pedido = Pedido::query()->whereKey($pago->pedido_id)->lockForUpdate()->firstOrFail();
            $pago = Pago::query()->whereKey($pago->id)->lockForUpdate()->firstOrFail();

            if ($pago->estado !== EstadoPago::EnRevision) {
                throw new OperacionNoPermitidaException('El pago no está en revisión.');
            }

            if (! $aprobar) {
                return $this->pagos->cambiarEstado($pago, EstadoPago::Rechazado, $actor, $motivo ?? 'Comprobante no válido.');
            }

            if ($pedido->estado !== EstadoPedido::Pendiente) {
                return $this->pagos->cambiarEstado($pago, EstadoPago::PorReembolsar, $actor,
                    'Transferencia verificada de un pedido ya cancelado: corresponde reembolso.');
            }

            $this->pagos->cambiarEstado($pago, EstadoPago::Aprobado, $actor);
            $this->pedidos->confirmarPorPago($pedido, $actor);

            return $pago;
        });
    }

    public function rutaComprobante(Pago $pago): ?string
    {
        $disco = Storage::disk(self::DISCO);

        return $pago->comprobante_path !== null && $disco->exists($pago->comprobante_path)
            ? $disco->path($pago->comprobante_path)
            : null;
    }

    /**
     * Reutiliza el pago pendiente (cambiando el método si hace falta) o crea un nuevo
     * intento si el anterior fue rechazado. Bloquea pedido y pago.
     *
     * @param  array<string, mixed>  $datos
     */
    private function prepararIntento(Pedido $pedido, MetodoPago $metodo, User $cliente, array $datos): Pago
    {
        $pedido = Pedido::query()->whereKey($pedido->id)->lockForUpdate()->firstOrFail();

        if ($pedido->estado !== EstadoPedido::Pendiente) {
            throw new OperacionNoPermitidaException('El pedido ya no admite pagos.');
        }

        $vigente = $pedido->pagoVigente()->lockForUpdate()->first();

        if ($vigente === null) {
            $pago = $this->pagos->crearPendiente($pedido, $metodo, $cliente);
            $pago->update($datos);

            return $pago;
        }

        if ($vigente->estado !== EstadoPago::Pendiente) {
            throw new OperacionNoPermitidaException($vigente->estado === EstadoPago::EnRevision
                ? 'Su comprobante está en revisión. Espere la verificación.'
                : 'El pedido ya tiene un pago registrado.');
        }

        $vigente->update([...$datos, 'metodo' => $metodo]);

        return $vigente;
    }
}
