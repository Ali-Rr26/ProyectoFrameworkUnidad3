<?php

namespace App\Console\Commands;

use App\Enums\EstadoPago;
use App\Enums\EstadoPedido;
use App\Exceptions\DominioException;
use App\Models\Empresa;
use App\Models\Pedido;
use App\Services\Horario\HorarioService;
use App\Services\Pedidos\PedidoService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

/**
 * Spec §1.3/§1.4: cancela los pedidos `pendiente` sin pago tras `minutos_sin_pago` y,
 * al cierre, todos los pendientes sin pago. Un comprobante en revisión cuenta como pago
 * en curso: esos pedidos esperan la verificación del Operador.
 */
#[Signature('pedidos:cancelar-vencidos')]
#[Description('Cancela pedidos pendientes sin pago (tiempo agotado o cafetería cerrada).')]
class CancelarPedidosVencidos extends Command
{
    public function handle(PedidoService $pedidos, HorarioService $horario): int
    {
        $cancelados = 0;

        Empresa::query()->activas()->with('configuracion')->each(function (Empresa $empresa) use ($pedidos, $horario, &$cancelados): void {
            $cerrada = ! $horario->estaAbierto($empresa);
            $limite = now()->subMinutes($empresa->configuracion->minutos_sin_pago ?? 30);

            $vencidos = Pedido::query()
                ->where('empresa_id', $empresa->id)
                ->where('estado', EstadoPedido::Pendiente)
                ->whereDoesntHave('pagos', fn (Builder $q) => $q->whereIn('estado', [EstadoPago::EnRevision, EstadoPago::Aprobado]))
                ->when(! $cerrada, fn (Builder $q) => $q->where('created_at', '<=', $limite))
                ->get();

            foreach ($vencidos as $pedido) {
                try {
                    $pedidos->cancelarPorSistema($pedido, $cerrada
                        ? 'La cafetería cerró sin recibir el pago.'
                        : 'No se recibió el pago a tiempo.');
                    $cancelados++;
                } catch (DominioException) {
                    // Cambió de estado en paralelo (p. ej. se pagó): se omite.
                }
            }
        });

        $this->info("Pedidos cancelados: {$cancelados}");

        return self::SUCCESS;
    }
}
