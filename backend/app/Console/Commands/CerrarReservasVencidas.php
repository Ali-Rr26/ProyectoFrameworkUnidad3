<?php

namespace App\Console\Commands;

use App\Enums\EstadoReserva;
use App\Exceptions\DominioException;
use App\Models\Reserva;
use App\Services\Reservas\ReservaService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Spec §1.3: confirmada sin check-in 15 min después del inicio → no asistió. Un grupo
 * grande que nadie aprobó antes de su hora se rechaza para no dejarlo en espera.
 */
#[Signature('reservas:cerrar-vencidas')]
#[Description('Marca inasistencias y rechaza pendientes cuya hora ya pasó.')]
class CerrarReservasVencidas extends Command
{
    private const TOLERANCIA_MINUTOS = 15;

    public function handle(ReservaService $reservas): int
    {
        $total = 0;

        Reserva::query()->where('estado', EstadoReserva::Confirmada)
            ->where('inicio', '<=', now()->subMinutes(self::TOLERANCIA_MINUTOS))
            ->each(function (Reserva $reserva) use ($reservas, &$total): void {
                $total += $this->intentar(fn () => $reservas->marcarNoAsistio($reserva, null));
            });

        Reserva::query()->where('estado', EstadoReserva::Pendiente)->where('inicio', '<=', now())
            ->each(function (Reserva $reserva) use ($reservas, &$total): void {
                $total += $this->intentar(fn () => $reservas->rechazarPorSistema($reserva));
            });

        $this->info("Reservas cerradas: {$total}");

        return self::SUCCESS;
    }

    /** Si cambió de estado en paralelo (p. ej. check-in), se omite. */
    private function intentar(callable $accion): int
    {
        try {
            $accion();

            return 1;
        } catch (DominioException) {
            return 0;
        }
    }
}
