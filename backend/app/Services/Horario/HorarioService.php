<?php

namespace App\Services\Horario;

use App\Events\AccionAuditable;
use App\Exceptions\FueraDeHorarioException;
use App\Models\CierreEspecial;
use App\Models\Empresa;
use App\Models\HorarioAtencion;
use App\Models\User;
use App\Support\Franja;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Horario de atención por empresa (spec §1.4). Regla de negocio, no middleware:
 * la usan PedidoService y ReservaService. La hora es siempre la del servidor,
 * expresada en la zona horaria de la empresa.
 */
class HorarioService
{
    /** Días que se revisan para encontrar la próxima apertura. */
    private const DIAS_BUSQUEDA = 14;

    /** @var array<int, Collection<int, HorarioAtencion>> Horario semanal por empresa, por día ISO. */
    private array $horarios = [];

    public function ahora(Empresa $empresa): CarbonImmutable
    {
        return CarbonImmutable::now($empresa->zona_horaria);
    }

    public function estaAbierto(Empresa $empresa, ?CarbonImmutable $momento = null): bool
    {
        $momento = $this->enZona($empresa, $momento);
        $turno = $this->turnoDelDia($empresa, $momento);

        return $turno !== null && $momento->gte($turno->inicio) && $momento->lt($turno->fin);
    }

    /** Pedidos: dentro del horario y antes del corte (por defecto 30 min antes del cierre). */
    public function aceptaPedidos(Empresa $empresa, ?CarbonImmutable $momento = null): bool
    {
        $momento = $this->enZona($empresa, $momento);
        $turno = $this->turnoDelDia($empresa, $momento);

        return $turno !== null
            && $momento->gte($turno->inicio)
            && $momento->lt($turno->fin->subMinutes($this->corteMinutos($empresa)));
    }

    public function asegurarAceptaPedidos(Empresa $empresa, ?CarbonImmutable $momento = null): void
    {
        if (! $this->aceptaPedidos($empresa, $momento)) {
            throw FueraDeHorarioException::paraPedidos($this->proximaApertura($empresa, $momento));
        }
    }

    /** Reservas: la franja empieza después de la apertura y termina a más tardar al cierre del mismo día. */
    public function franjaValida(Empresa $empresa, Franja $franja): bool
    {
        $inicio = $franja->inicio->setTimezone($empresa->zona_horaria);
        $fin = $franja->fin->setTimezone($empresa->zona_horaria);
        $turno = $this->turnoDelDia($empresa, $inicio);

        return $turno !== null && $inicio->gte($turno->inicio) && $fin->lte($turno->fin);
    }

    public function asegurarFranjaValida(Empresa $empresa, Franja $franja): void
    {
        if (! $this->franjaValida($empresa, $franja)) {
            throw FueraDeHorarioException::franjaNoValida();
        }
    }

    /** Próxima apertura posterior a `$momento`, o null si no hay días de atención configurados. */
    public function proximaApertura(Empresa $empresa, ?CarbonImmutable $momento = null): ?CarbonImmutable
    {
        $momento = $this->enZona($empresa, $momento);
        $cierres = $empresa->cierresEspeciales()
            ->whereBetween('fecha', [$momento->toDateString(), $momento->addDays(self::DIAS_BUSQUEDA)->toDateString()])
            ->pluck('fecha')
            ->map(fn ($fecha): string => $fecha->toDateString())
            ->all();

        foreach (range(0, self::DIAS_BUSQUEDA) as $dias) {
            $turno = $this->turnoDelDia($empresa, $momento->startOfDay()->addDays($dias), $cierres);

            if ($turno !== null && $turno->inicio->gt($momento)) {
                return $turno->inicio;
            }
        }

        return null;
    }

    /**
     * Estado para mostrar «Abierto / Cerrado — abre a las 08:00».
     *
     * @return array{abierto: bool, acepta_pedidos: bool, cierra_a: string|null, proxima_apertura: string|null}
     */
    public function estado(Empresa $empresa, ?CarbonImmutable $momento = null): array
    {
        $momento = $this->enZona($empresa, $momento);
        $abierto = $this->estaAbierto($empresa, $momento);

        return [
            'abierto' => $abierto,
            'acepta_pedidos' => $this->aceptaPedidos($empresa, $momento),
            'cierra_a' => $abierto ? $this->turnoDelDia($empresa, $momento)?->fin->toIso8601String() : null,
            'proxima_apertura' => $abierto ? null : $this->proximaApertura($empresa, $momento)?->toIso8601String(),
        ];
    }

    /**
     * Reemplaza el horario semanal (un registro por día, ISO 1 = lunes).
     *
     * @param  list<array{dia_semana: int, apertura: string, cierre: string, activo: bool}>  $dias
     * @return Collection<int, HorarioAtencion>
     */
    public function actualizarHorario(Empresa $empresa, array $dias, User $actor): Collection
    {
        return DB::transaction(function () use ($empresa, $dias, $actor): Collection {
            $antes = $this->semana($empresa)->map->only(['dia_semana', 'apertura', 'cierre', 'activo'])->all();

            foreach ($dias as $dia) {
                $empresa->horarios()->updateOrCreate(['dia_semana' => $dia['dia_semana']], $dia);
            }

            unset($this->horarios[$empresa->id]);
            $despues = $this->semana($empresa);
            event(new AccionAuditable('horario_actualizado', $actor, $empresa, ['dias' => $antes], [
                'dias' => $despues->map->only(['dia_semana', 'apertura', 'cierre', 'activo'])->all(),
            ], $empresa->id));

            return $despues;
        });
    }

    /** @return Collection<int, HorarioAtencion> */
    public function semana(Empresa $empresa): Collection
    {
        return $empresa->horarios()->orderBy('dia_semana')->get();
    }

    /** @param  array{fecha: string, motivo: string}  $datos */
    public function agregarCierre(Empresa $empresa, array $datos, User $actor): CierreEspecial
    {
        $cierre = $empresa->cierresEspeciales()->create($datos);
        event(new AccionAuditable('cierre_especial_creado', $actor, $cierre, null, $datos, $empresa->id));

        return $cierre;
    }

    public function eliminarCierre(CierreEspecial $cierre, User $actor): void
    {
        $cierre->delete();
        event(new AccionAuditable('cierre_especial_eliminado', $actor, $cierre, [
            'fecha' => $cierre->fecha->toDateString(), 'motivo' => $cierre->motivo,
        ], null, $cierre->empresa_id));
    }

    /**
     * Turno [apertura, cierre) del día de `$fecha` en la zona de la empresa; null si cierra ese día.
     *
     * @param  list<string>|null  $cierres  Fechas de cierre ya cargadas (evita una consulta por día).
     */
    /** Turno [apertura, cierre) del día (zona de la empresa); null si ese día cierra. */
    public function turnoDe(Empresa $empresa, CarbonImmutable $fecha): ?Franja
    {
        return $this->turnoDelDia($empresa, $fecha->setTimezone($empresa->zona_horaria)->startOfDay());
    }

    private function turnoDelDia(Empresa $empresa, CarbonImmutable $fecha, ?array $cierres = null): ?Franja
    {
        $dia = $fecha->toDateString();
        $cerrado = $cierres !== null
            ? in_array($dia, $cierres, true)
            : $empresa->cierresEspeciales()->whereDate('fecha', $dia)->exists();

        $horario = $this->horarios[$empresa->id] ??= $empresa->horarios()->where('activo', true)->get()->keyBy('dia_semana');
        $horario = $horario->get($fecha->dayOfWeekIso);

        if ($cerrado || $horario === null) {
            return null;
        }

        return new Franja(
            CarbonImmutable::parse("{$dia} {$horario->apertura}", $empresa->zona_horaria),
            CarbonImmutable::parse("{$dia} {$horario->cierre}", $empresa->zona_horaria),
        );
    }

    private function corteMinutos(Empresa $empresa): int
    {
        return (int) ($empresa->configuracion()->value('corte_pedidos_minutos') ?? 30);
    }

    private function enZona(Empresa $empresa, ?CarbonImmutable $momento): CarbonImmutable
    {
        return ($momento ?? CarbonImmutable::now())->setTimezone($empresa->zona_horaria);
    }
}
