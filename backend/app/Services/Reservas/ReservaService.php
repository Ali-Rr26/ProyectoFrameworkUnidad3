<?php

namespace App\Services\Reservas;

use App\Enums\EstadoReserva;
use App\Events\AccionAuditable;
use App\Events\ReservaCambioDeEstado;
use App\Exceptions\OperacionNoPermitidaException;
use App\Exceptions\SinDisponibilidadException;
use App\Exceptions\TransicionNoPermitidaException;
use App\Models\Empresa;
use App\Models\Mesa;
use App\Models\Reserva;
use App\Models\ReservaMesa;
use App\Models\User;
use App\Services\Empresas\ConfiguracionService;
use App\Services\Horario\HorarioService;
use App\Support\Franja;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Ciclo de vida de la reserva (spec §1.3 «Reserva»). La disponibilidad se calcula en la
 * aplicación, pero quien decide ante dos reservas simultáneas es la restricción EXCLUDE
 * de `reserva_mesa`: si gana otra, se prueba la siguiente mesa o se responde 409.
 */
class ReservaService
{
    /** Violación de una restricción EXCLUDE en PostgreSQL. */
    private const EXCLUSION = '23P01';

    /** Minutos antes del inicio desde los que se admite el check-in. */
    private const CHECKIN_ANTICIPADO = 30;

    public function __construct(
        private readonly HorarioService $horario,
        private readonly ConfiguracionService $configuracion,
    ) {}

    /**
     * Grupo dentro del límite → confirmada con mesa asignada; mayor → pendiente de
     * aprobación (sin mesa). Misma clave de idempotencia → la reserva existente.
     */
    public function crear(Empresa $empresa, User $cliente, CarbonImmutable $inicio, int $personas, ?string $notas, string $idempotencyKey): Reserva
    {
        $existente = Reserva::query()->withoutGlobalScopes()
            ->where('user_id', $cliente->id)->where('idempotency_key', $idempotencyKey)->first();

        if ($existente !== null) {
            return $existente;
        }

        $config = $this->configuracion->de($empresa);
        $franja = new Franja($inicio->utc(), $inicio->utc()->addMinutes($config->duracion_reserva_minutos));
        $this->horario->asegurarFranjaValida($empresa, $franja);
        $estado = $personas > $config->limite_personas_grupo ? EstadoReserva::Pendiente : EstadoReserva::Confirmada;

        $reserva = DB::transaction(function () use ($empresa, $cliente, $franja, $personas, $notas, $idempotencyKey, $estado): Reserva {
            $reserva = new Reserva([
                'user_id' => $cliente->id,
                'codigo' => $this->codigoUnico($empresa),
                'estado' => $estado,
                'personas' => $personas,
                'inicio' => $franja->inicio,
                'fin' => $franja->fin,
                'notas' => $notas,
                'idempotency_key' => $idempotencyKey,
            ]);
            $reserva->empresa()->associate($empresa)->save();
            $reserva->registrarEstado(null, $estado, $cliente);

            if ($estado === EstadoReserva::Confirmada) {
                $this->asignarAutomatica($reserva);
            }

            return $reserva;
        });

        event(new ReservaCambioDeEstado($reserva, null, $estado));

        return $reserva;
    }

    /**
     * Franjas del día (cada 30 min) con su disponibilidad para `$personas`. Tres consultas
     * en total: mesas candidatas, ocupación y bloqueos del día.
     *
     * @return list<array{inicio: string, fin: string, disponible: bool, requiere_aprobacion: bool}>
     */
    public function disponibilidad(Empresa $empresa, CarbonImmutable $fecha, int $personas): array
    {
        $turno = $this->horario->turnoDe($empresa, $fecha);

        if ($turno === null) {
            return [];
        }

        $config = $this->configuracion->de($empresa);
        $grupoGrande = $personas > $config->limite_personas_grupo;
        $mesas = $this->mesasLibres($empresa, $personas, $turno)->get(['id']);
        $ocupadas = $this->ocupacion($empresa, $mesas->pluck('id')->all(), $turno);
        $ahora = CarbonImmutable::now();
        $franjas = [];

        for ($inicio = $turno->inicio; $inicio->addMinutes($config->duracion_reserva_minutos)->lte($turno->fin); $inicio = $inicio->addMinutes(30)) {
            if ($inicio->lte($ahora)) {
                continue;
            }

            $fin = $inicio->addMinutes($config->duracion_reserva_minutos);
            $libre = $mesas->contains(fn (Mesa $mesa): bool => ! $ocupadas->contains(
                fn (array $o): bool => $o['mesa_id'] === $mesa->id && $o['inicio']->lt($fin) && $o['fin']->gt($inicio),
            ));

            $franjas[] = [
                'inicio' => $inicio->toIso8601String(),
                'fin' => $fin->toIso8601String(),
                'disponible' => $grupoGrande || $libre,
                'requiere_aprobacion' => $grupoGrande,
            ];
        }

        return $franjas;
    }

    /**
     * Supervisor: aprueba un grupo grande asignando una o varias mesas.
     *
     * @param  Collection<int, Mesa>  $mesas
     */
    public function aprobar(Reserva $reserva, Collection $mesas, User $actor): Reserva
    {
        return $this->transicionar($reserva, EstadoReserva::Confirmada, $actor, null, function (Reserva $r) use ($mesas): void {
            if ($mesas->sum('capacidad') < $r->personas) {
                throw new OperacionNoPermitidaException("Las mesas elegidas suman menos de {$r->personas} lugares.");
            }

            foreach ($mesas as $mesa) {
                if (! $this->asignar($r, $mesa)) {
                    throw new SinDisponibilidadException("La mesa {$mesa->numero} no está libre en esa franja.");
                }
            }
        });
    }

    public function rechazar(Reserva $reserva, User $actor, string $motivo): Reserva
    {
        return $this->transicionar($reserva, EstadoReserva::Rechazada, $actor, $motivo);
    }

    /** Tarea programada: grupo grande que nadie aprobó antes de su hora. */
    public function rechazarPorSistema(Reserva $reserva): Reserva
    {
        return $this->transicionar($reserva, EstadoReserva::Rechazada, null, 'No se pudo aprobar antes de la hora de la reserva.');
    }

    /** Operador: el cliente llegó (desde 30 min antes del inicio). */
    public function checkin(Reserva $reserva, User $actor): Reserva
    {
        return $this->transicionar($reserva, EstadoReserva::EnCurso, $actor, null, function (Reserva $r): void {
            if (CarbonImmutable::now()->lt($r->inicio->subMinutes(self::CHECKIN_ANTICIPADO))) {
                throw new OperacionNoPermitidaException('El check-in se habilita '.self::CHECKIN_ANTICIPADO.' minutos antes de la reserva.');
            }
        });
    }

    public function completar(Reserva $reserva, User $actor): Reserva
    {
        return $this->transicionar($reserva, EstadoReserva::Completada, $actor);
    }

    /** Operador (desde la hora de inicio) o el sistema (15 min después, sin check-in). */
    public function marcarNoAsistio(Reserva $reserva, ?User $actor): Reserva
    {
        return $this->transicionar($reserva, EstadoReserva::NoAsistio, $actor, null, function (Reserva $r): void {
            if (CarbonImmutable::now()->lt($r->inicio)) {
                throw new OperacionNoPermitidaException('Aún no es la hora de la reserva.');
            }
        });
    }

    /** Cliente: hasta `cancelacion_reserva_horas` (2 h por defecto) antes del inicio. */
    public function cancelarPorCliente(Reserva $reserva, User $cliente): Reserva
    {
        $horas = $this->configuracion->de($reserva->empresa()->firstOrFail())->cancelacion_reserva_horas;

        return $this->transicionar($reserva, EstadoReserva::Cancelada, $cliente, 'Cancelada por el cliente.', function (Reserva $r) use ($horas): void {
            if (CarbonImmutable::now()->gt($r->inicio->subHours($horas))) {
                throw new OperacionNoPermitidaException("Solo puede cancelar hasta {$horas} horas antes. Comuníquese con la cafetería.");
            }
        });
    }

    /** Personal (Operador o Supervisor): en cualquier momento, con motivo. */
    public function cancelar(Reserva $reserva, User $actor, string $motivo): Reserva
    {
        $reserva = $this->transicionar($reserva, EstadoReserva::Cancelada, $actor, $motivo);
        event(new AccionAuditable('reserva_cancelada', $actor, $reserva, null, ['codigo' => $reserva->codigo, 'motivo' => $motivo], $reserva->empresa_id));

        return $reserva;
    }

    /** @param  (callable(Reserva): void)|null  $antes */
    private function transicionar(Reserva $reserva, EstadoReserva $a, ?User $actor, ?string $motivo = null, ?callable $antes = null): Reserva
    {
        $resultado = DB::transaction(function () use ($reserva, $a, $actor, $motivo, $antes): array {
            $reserva = Reserva::query()->withoutGlobalScopes()->whereKey($reserva->getKey())->lockForUpdate()->firstOrFail();
            $de = $reserva->estado;

            if (! $de->puedeTransicionarA($a)) {
                throw TransicionNoPermitidaException::reserva($de, $a);
            }

            if ($antes !== null) {
                $antes($reserva);
            }

            if ($de->ocupaMesa() && ! $a->ocupaMesa()) {
                $reserva->asignaciones()->update(['activa' => false]); // libera la mesa
            }

            $reserva->update(['estado' => $a]);
            $reserva->registrarEstado($de, $a, $actor, $motivo);

            return [$reserva, $de];
        });

        [$reserva, $de] = $resultado;
        event(new ReservaCambioDeEstado($reserva, $de, $a, $motivo));

        return $reserva;
    }

    /**
     * Supervisor: mesas que puede asignar al aprobar la reserva. Capacidad mínima 1 porque
     * un grupo grande puede ocupar varias mesas; la suma la valida `aprobar()`.
     *
     * @return Collection<int, Mesa>
     */
    public function mesasDisponiblesPara(Reserva $reserva): Collection
    {
        return $this->mesasSinOcupar($reserva->empresa()->firstOrFail(), 1, $reserva->franja())
            ->orderBy('numero')->get();
    }

    /** La mesa más chica que alcance; si otra reserva la gana a la vez, prueba la siguiente. */
    private function asignarAutomatica(Reserva $reserva): void
    {
        $candidatas = $this->mesasSinOcupar($reserva->empresa()->firstOrFail(), $reserva->personas, $reserva->franja())
            ->orderBy('capacidad')->orderBy('numero')->get();

        foreach ($candidatas as $mesa) {
            if ($this->asignar($reserva, $mesa)) {
                return;
            }
        }

        throw new SinDisponibilidadException('No hay mesas disponibles para esa franja y número de personas.');
    }

    /** Inserta la asignación en un savepoint; false si la EXCLUDE la rechaza o la mesa está bloqueada. */
    private function asignar(Reserva $reserva, Mesa $mesa): bool
    {
        if ($this->solapa($mesa->bloqueos()->getQuery(), $reserva->franja())->exists()) {
            return false;
        }

        try {
            DB::transaction(fn () => ReservaMesa::query()->create([
                'empresa_id' => $reserva->empresa_id,
                'reserva_id' => $reserva->id,
                'mesa_id' => $mesa->id,
                'periodo' => $reserva->franja(),
            ]));

            return true;
        } catch (QueryException $e) {
            if ($e->getCode() !== self::EXCLUSION) {
                throw $e;
            }

            return false;
        }
    }

    /**
     * Mesas activas de la empresa con capacidad suficiente y sin bloqueos en la franja.
     *
     * @return Builder<Mesa>
     */
    private function mesasLibres(Empresa $empresa, int $personas, Franja $franja): Builder
    {
        return Mesa::query()->withoutGlobalScopes()
            ->where('empresa_id', $empresa->id)->where('activa', true)->where('capacidad', '>=', $personas)
            ->whereDoesntHave('bloqueos', fn (Builder $q) => $this->solapa($q, $franja));
    }

    /**
     * Mesas libres que además no tienen otra reserva activa solapada con la franja.
     *
     * @return Builder<Mesa>
     */
    private function mesasSinOcupar(Empresa $empresa, int $personas, Franja $franja): Builder
    {
        return $this->mesasLibres($empresa, $personas, $franja)
            ->whereDoesntHave('asignaciones', fn (Builder $q) => $this->solapa($q->where('activa', true), $franja));
    }

    /**
     * Asignaciones activas de esas mesas dentro del turno.
     *
     * @param  list<int>  $mesaIds
     * @return Collection<int, array{mesa_id: int, inicio: CarbonImmutable, fin: CarbonImmutable}>
     */
    private function ocupacion(Empresa $empresa, array $mesaIds, Franja $turno): Collection
    {
        return $this->solapa(ReservaMesa::query()->where('empresa_id', $empresa->id)->where('activa', true)->whereIn('mesa_id', $mesaIds), $turno)
            ->get()->map(fn (ReservaMesa $o): array => ['mesa_id' => $o->mesa_id, 'inicio' => $o->periodo->inicio, 'fin' => $o->periodo->fin]);
    }

    /**
     * @template T of Builder
     *
     * @param  T  $consulta
     * @return T
     */
    private function solapa(Builder $consulta, Franja $franja): Builder
    {
        return $consulta->whereRaw("periodo && tstzrange(?, ?, '[)')", [$franja->inicio->toIso8601String(), $franja->fin->toIso8601String()]);
    }

    private function codigoUnico(Empresa $empresa): string
    {
        do {
            $codigo = 'R-'.strtoupper(Str::random(6));
        } while (Reserva::query()->withoutGlobalScopes()->where('empresa_id', $empresa->id)->where('codigo', $codigo)->exists());

        return $codigo;
    }
}
