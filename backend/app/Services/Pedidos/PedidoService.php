<?php

namespace App\Services\Pedidos;

use App\Enums\EstadoPago;
use App\Enums\EstadoPedido;
use App\Enums\MetodoPago;
use App\Enums\TipoEntrega;
use App\Events\AccionAuditable;
use App\Events\PedidoCambioDeEstado;
use App\Exceptions\OperacionNoPermitidaException;
use App\Exceptions\TransicionNoPermitidaException;
use App\Models\Empresa;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\User;
use App\Services\Catalogo\InventarioService;
use App\Services\Envios\EnvioService;
use App\Services\Horario\HorarioService;
use App\Services\Pagos\PagoService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Ciclo de vida del pedido (spec §1.3 «Pedido»): cada transición en una transacción. */
class PedidoService
{
    public function __construct(
        private readonly HorarioService $horario,
        private readonly InventarioService $inventario,
        private readonly PagoService $pagos,
        private readonly EnvioService $envios,
    ) {}

    /**
     * Crea el pedido con stock bloqueado y total calculado en el servidor. Si la clave de
     * idempotencia ya se usó, devuelve el pedido existente sin crear otro.
     *
     * @param  array<string, int>  $items  uuid de producto → cantidad
     */
    public function crear(Empresa $empresa, User $cliente, array $items, MetodoPago $metodo, ?string $notas, string $idempotencyKey, ?DatosEntrega $entrega = null): Pedido
    {
        $existente = $cliente->pedidos()->where('idempotency_key', $idempotencyKey)->first();

        if ($existente !== null) {
            return $existente;
        }

        $this->horario->asegurarAceptaPedidos($empresa);
        $entrega ??= DatosEntrega::retiro();

        return DB::transaction(function () use ($empresa, $cliente, $items, $metodo, $notas, $idempotencyKey, $entrega): Pedido {
            // Orden fijo por id: dos pedidos simultáneos bloquean en el mismo orden (sin deadlock).
            $productos = Producto::query()->whereIn('uuid', array_keys($items))
                ->orderBy('id')->lockForUpdate()->get()->keyBy('uuid');

            $lineas = [];

            foreach ($items as $uuid => $cantidad) {
                $producto = $productos->get($uuid) ?? throw new OperacionNoPermitidaException('Uno de los productos ya no existe.');
                $this->inventario->descontar($producto, $cantidad);
                $lineas[] = ['empresa_id' => $empresa->id, 'producto_id' => $producto->id, 'cantidad' => $cantidad, 'precio_unitario' => $producto->precio];
            }

            $importes = $this->importes($empresa, $productos, $items, $entrega);

            $pedido = $cliente->pedidos()->create([
                ...$entrega->atributos(),
                ...$importes,
                'codigo' => $this->codigoUnico($empresa),
                'estado' => EstadoPedido::Pendiente,
                'notas' => $notas,
                'idempotency_key' => $idempotencyKey,
            ]);
            $pedido->items()->createMany($lineas);
            $pedido->registrarEstado(null, EstadoPedido::Pendiente, $cliente);
            $this->pagos->crearPendiente($pedido, $metodo, $cliente);

            return $pedido;
        });
    }

    /**
     * Subtotal, envío y total que tendría el pedido, sin reservar stock (para mostrar el
     * recargo antes de pedir). Mismas reglas que al crear.
     *
     * \param  array<string, int>  $items
     * \return array{subtotal: string, costo_envio: string, total: string}
     */
    public function cotizar(Empresa $empresa, array $items, DatosEntrega $entrega): array
    {
        return $this->importes($empresa, Producto::query()->whereIn('uuid', array_keys($items))->get()->keyBy('uuid'), $items, $entrega);
    }

    /** Pago aprobado (tarjeta o transferencia verificada) → confirmado. */
    public function confirmarPorPago(Pedido $pedido, ?User $actor): Pedido
    {
        return $this->transicionar($pedido, EstadoPedido::Confirmado, $actor);
    }

    /** Efectivo: el Operador acepta el pedido (spec §1.3). */
    public function aceptarEfectivo(Pedido $pedido, User $actor): Pedido
    {
        return $this->transicionar($pedido, EstadoPedido::Confirmado, $actor, null, function (Pedido $p): void {
            if ($p->pagoVigente()->first()?->metodo !== MetodoPago::Efectivo) {
                throw new OperacionNoPermitidaException('Solo los pedidos en efectivo se confirman manualmente; los demás se confirman al aprobarse el pago.');
            }
        });
    }

    public function preparar(Pedido $pedido, User $actor): Pedido
    {
        return $this->transicionar($pedido, EstadoPedido::EnPreparacion, $actor);
    }

    public function marcarListo(Pedido $pedido, User $actor): Pedido
    {
        return $this->transicionar($pedido, EstadoPedido::Listo, $actor);
    }

    /**
     * Operador: asigna (o cambia) el repartidor de un pedido a domicilio que aún no sale.
     * El repartidor ya se validó como de la misma empresa y activo.
     */
    public function asignarRepartidor(Pedido $pedido, User $repartidor, User $actor): Pedido
    {
        return DB::transaction(function () use ($pedido, $repartidor, $actor): Pedido {
            $pedido = Pedido::query()->whereKey($pedido->getKey())->lockForUpdate()->firstOrFail();
            $porSalir = [EstadoPedido::Confirmado, EstadoPedido::EnPreparacion, EstadoPedido::Listo];

            if ($pedido->tipo_entrega !== TipoEntrega::Domicilio || ! in_array($pedido->estado, $porSalir, true)) {
                throw new OperacionNoPermitidaException('Solo se asigna repartidor a pedidos a domicilio confirmados que aún no salen.');
            }

            $antes = $pedido->repartidor_id === null ? null : User::query()->whereKey($pedido->repartidor_id)->value('uuid');
            $pedido->repartidor()->associate($repartidor)->save();
            event(new AccionAuditable('pedido_repartidor_asignado', $actor, $pedido,
                ['repartidor' => $antes], ['repartidor' => $repartidor->uuid, 'codigo' => $pedido->codigo], $pedido->empresa_id));

            return $pedido;
        });
    }

    /** Domicilio: sale con el repartidor asignado («Enviado» del caso práctico). */
    public function enviar(Pedido $pedido, User $actor): Pedido
    {
        return $this->transicionar($pedido, EstadoPedido::EnCamino, $actor, null, function (Pedido $p): void {
            if ($p->repartidor_id === null) {
                throw new OperacionNoPermitidaException('Asigne un repartidor antes de enviar el pedido.');
            }
        });
    }

    /** Al entregar se registra el pago en efectivo (spec §1.3). */
    public function entregar(Pedido $pedido, User $actor): Pedido
    {
        return $this->transicionar($pedido, EstadoPedido::Entregado, $actor, null, function (Pedido $p) use ($actor): void {
            $pago = $p->pagoVigente()->lockForUpdate()->first();

            if ($pago?->metodo === MetodoPago::Efectivo && $pago->estado === EstadoPago::Pendiente) {
                $this->pagos->registrarEfectivo($pago, $actor);
            }
        });
    }

    /** Personal: pendiente (Operador) o confirmado/en preparación (Supervisor, con motivo). */
    public function cancelar(Pedido $pedido, User $actor, ?string $motivo): Pedido
    {
        return $this->cerrar($pedido, EstadoPedido::Cancelado, $actor, $motivo ?? 'Cancelado por la cafetería.');
    }

    /**
     * El cliente cancela mientras no empiece la preparación (pendiente o confirmado),
     * con devolución de stock y reembolso si ya pagó. Permiso `pedidos.cancelar_propios`.
     */
    public function cancelarPorCliente(Pedido $pedido, User $cliente): Pedido
    {
        if (! $pedido->estado->cancelablePorCliente()) {
            throw new OperacionNoPermitidaException('Su pedido ya se está preparando y no puede cancelarse. Comuníquese con la cafetería.');
        }

        return $this->cerrar($pedido, EstadoPedido::Cancelado, $cliente, 'Cancelado por el cliente.');
    }

    /** Tarea programada: sin pago a tiempo o al cierre (spec §1.4). */
    public function cancelarPorSistema(Pedido $pedido, string $motivo): Pedido
    {
        return $this->cerrar($pedido, EstadoPedido::Cancelado, null, $motivo);
    }

    public function anular(Pedido $pedido, User $actor, string $motivo): Pedido
    {
        return $this->cerrar($pedido, EstadoPedido::Anulado, $actor, $motivo);
    }

    /** Cancelar o anular: devuelve stock y libera el pago (reembolso si estaba cobrado). */
    private function cerrar(Pedido $pedido, EstadoPedido $a, ?User $actor, string $motivo): Pedido
    {
        /** @var EstadoPago|null $dinero Se asigna por referencia al liberar el pago. */
        $dinero = null;

        $pedido = $this->transicionar($pedido, $a, $actor, $motivo, function (Pedido $p) use ($actor, $motivo, &$dinero): void {
            $this->inventario->devolver($p);
            $dinero = $this->pagos->liberar($p, $actor, $motivo);
        }, function () use (&$dinero): ?EstadoPago {
            return $dinero; // por referencia: se conoce tras liberar el pago
        });

        // Cancelaciones y anulaciones del personal quedan en la auditoría (spec §4.9.5).
        if ($actor !== null && ! $pedido->esDe($actor)) {
            event(new AccionAuditable("pedido_{$a->value}", $actor, $pedido, null, [
                'codigo' => $pedido->codigo, 'motivo' => $motivo, 'pago' => $dinero?->value,
            ], $pedido->empresa_id));
        }

        return $pedido;
    }

    /**
     * @param  (callable(Pedido): void)|null  $antes  Reglas y efectos propios de la transición.
     * @param  (callable(): ?EstadoPago)|null  $dinero  Situación del pago al cerrar (para el correo).
     */
    private function transicionar(Pedido $pedido, EstadoPedido $a, ?User $actor, ?string $motivo = null, ?callable $antes = null, ?callable $dinero = null): Pedido
    {
        return DB::transaction(function () use ($pedido, $a, $actor, $motivo, $antes, $dinero): Pedido {
            $pedido = Pedido::query()->whereKey($pedido->getKey())->lockForUpdate()->firstOrFail();
            $de = $pedido->estado;

            if (! $de->puedeTransicionarA($a) || ! $pedido->tipo_entrega->admite($de, $a)) {
                throw TransicionNoPermitidaException::pedido($de, $a);
            }

            if ($de->exigeMotivoPara($a) && blank($motivo)) {
                throw new OperacionNoPermitidaException('Debe indicar el motivo.');
            }

            if ($antes !== null) {
                $antes($pedido);
            }

            $pedido->update(['estado' => $a]);
            $pedido->registrarEstado($de, $a, $actor, $motivo);
            event(new PedidoCambioDeEstado($pedido, $de, $a, $motivo, $dinero === null ? null : $dinero()));

            return $pedido;
        });
    }

    /**
     * Importes calculados en el servidor con bcmath; el recargo lo decide EnvioService.
     *
     * \param  Collection<string, Producto>  $productos  por uuid
     * \param  array<string, int>  $items
     * \return array{subtotal: string, costo_envio: string, total: string}
     */
    private function importes(Empresa $empresa, Collection $productos, array $items, DatosEntrega $entrega): array
    {
        $subtotal = '0.00';

        foreach ($items as $uuid => $cantidad) {
            $producto = $productos->get($uuid) ?? throw new OperacionNoPermitidaException('Uno de los productos ya no existe.');
            $subtotal = bcadd($subtotal, bcmul((string) $producto->precio, (string) $cantidad, 2), 2);
        }

        $envio = $this->envios->costo($empresa, $entrega, $subtotal);

        return ['subtotal' => $subtotal, 'costo_envio' => $envio, 'total' => bcadd($subtotal, $envio, 2)];
    }

    private function codigoUnico(Empresa $empresa): string
    {
        do {
            $codigo = 'P-'.strtoupper(Str::random(6));
        } while ($empresa->pedidos()->where('codigo', $codigo)->exists());

        return $codigo;
    }
}
