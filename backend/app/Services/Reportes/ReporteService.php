<?php

namespace App\Services\Reportes;

use App\Enums\EstadoPedido;
use App\Enums\EstadoReserva;
use App\Models\Empresa;
use App\Services\Horario\HorarioService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Reportes agregados en SQL (una consulta por reporte, sin cargar modelos). Se filtra
 * siempre por `empresa_id` de forma explícita; null solo para el Superadmin (global).
 * Las fechas se agrupan en la zona horaria de la empresa.
 */
class ReporteService
{
    /** Pedidos que cuentan como venta: confirmados en adelante, sin cancelados ni anulados. */
    private const VENDIDOS = [EstadoPedido::Confirmado, EstadoPedido::EnPreparacion, EstadoPedido::Listo, EstadoPedido::EnCamino, EstadoPedido::Entregado];

    /** Reservas que ocuparon (u ocupan) mesa. */
    private const OCUPARON = [EstadoReserva::Confirmada, EstadoReserva::EnCurso, EstadoReserva::Completada];

    public function __construct(private readonly HorarioService $horario) {}

    /** @return Collection<int, object{fecha: string, pedidos: int, subtotal: string, envios: string, total: string}> */
    public function ventasPorDia(Empresa $empresa, CarbonImmutable $desde, CarbonImmutable $hasta): Collection
    {
        /** @var Collection<int, object{fecha: string, pedidos: int, subtotal: string, envios: string, total: string}> */
        return $this->vendidos($empresa->id, $desde, $hasta)
            ->selectRaw('(created_at AT TIME ZONE ?)::date AS fecha, count(*) AS pedidos, sum(subtotal) AS subtotal,
                sum(costo_envio) AS envios, sum(total) AS total', [$empresa->zona_horaria])
            ->groupByRaw('1')->orderBy('fecha')->get();
    }

    /** @return Collection<int, object{producto: string, cantidad: int, importe: string}> */
    public function masVendidos(Empresa $empresa, CarbonImmutable $desde, CarbonImmutable $hasta, int $limite = 20): Collection
    {
        /** @var Collection<int, object{producto: string, cantidad: int, importe: string}> */
        return DB::table('pedido_items as i')
            ->join('pedidos as p', 'p.id', '=', 'i.pedido_id')
            ->join('productos as pr', 'pr.id', '=', 'i.producto_id')
            ->where('p.empresa_id', $empresa->id)
            ->whereIn('p.estado', array_map(fn (EstadoPedido $e): string => $e->value, self::VENDIDOS))
            ->whereBetween('p.created_at', [$desde->utc(), $hasta->utc()])
            ->groupBy('pr.id', 'pr.nombre')
            ->selectRaw('pr.nombre AS producto, sum(i.cantidad) AS cantidad, sum(i.cantidad * i.precio_unitario) AS importe')
            ->orderByDesc('cantidad')->orderBy('pr.nombre')->limit($limite)->get();
    }

    /**
     * Reservas por día con inasistencias y ocupación (minutos-mesa reservados sobre los
     * minutos-mesa del turno).
     *
     * @return list<array<string, mixed>>
     */
    public function reservasPorDia(Empresa $empresa, CarbonImmutable $desde, CarbonImmutable $hasta): array
    {
        $zona = $empresa->zona_horaria;
        $rango = [$desde->utc(), $hasta->utc()];

        $dias = DB::table('reservas')->where('empresa_id', $empresa->id)->whereBetween('inicio', $rango)
            ->selectRaw("(inicio AT TIME ZONE ?)::date AS fecha, count(*) AS reservas, sum(personas) AS personas,
                count(*) FILTER (WHERE estado = 'completada') AS completadas,
                count(*) FILTER (WHERE estado = 'no_asistio') AS no_asistio,
                count(*) FILTER (WHERE estado = 'cancelada') AS canceladas,
                count(*) FILTER (WHERE estado = 'rechazada') AS rechazadas", [$zona])
            ->groupByRaw('1')->orderBy('fecha')->get();

        $minutosOcupados = DB::table('reserva_mesa as rm')->join('reservas as r', 'r.id', '=', 'rm.reserva_id')
            ->where('r.empresa_id', $empresa->id)->whereBetween('r.inicio', $rango)
            ->whereIn('r.estado', array_map(fn (EstadoReserva $e): string => $e->value, self::OCUPARON))
            ->selectRaw('(r.inicio AT TIME ZONE ?)::date AS fecha, sum(extract(epoch FROM upper(rm.periodo) - lower(rm.periodo)) / 60) AS minutos', [$zona])
            ->groupByRaw('1')->pluck('minutos', 'fecha');

        $mesas = DB::table('mesas')->where('empresa_id', $empresa->id)->where('activa', true)->count();

        return $dias->map(function (object $d) use ($empresa, $minutosOcupados, $mesas): array {
            $turno = $this->horario->turnoDe($empresa, CarbonImmutable::parse($d->fecha, $empresa->zona_horaria));
            $disponibles = $turno === null ? 0 : $turno->minutos() * $mesas;
            $atendidas = (int) $d->completadas + (int) $d->no_asistio;

            return [
                'fecha' => $d->fecha,
                'reservas' => (int) $d->reservas,
                'personas' => (int) $d->personas,
                'completadas' => (int) $d->completadas,
                'no_asistio' => (int) $d->no_asistio,
                'canceladas' => (int) $d->canceladas,
                'rechazadas' => (int) $d->rechazadas,
                'tasa_inasistencia' => $atendidas === 0 ? 0.0 : round((int) $d->no_asistio * 100 / $atendidas, 1),
                'ocupacion' => $disponibles === 0 ? 0.0 : round((float) ($minutosOcupados[$d->fecha] ?? 0) * 100 / $disponibles, 1),
            ];
        })->values()->all();
    }

    /**
     * Reporte operativo del día (Supervisor): pedidos y reservas por estado, ventas y mesas
     * ocupadas ahora.
     *
     * @return array<string, mixed>
     */
    public function delDia(Empresa $empresa): array
    {
        $hoy = CarbonImmutable::now($empresa->zona_horaria);
        $rango = [$hoy->startOfDay()->utc(), $hoy->endOfDay()->utc()];
        $porEstado = fn (string $tabla, string $columna): array => DB::table($tabla)->where('empresa_id', $empresa->id)
            ->whereBetween($columna, $rango)->groupBy('estado')->selectRaw('estado, count(*) AS total')
            ->pluck('total', 'estado')->map(fn ($n): int => (int) $n)->all();

        $ventas = $this->vendidos($empresa->id, $rango[0], $rango[1])->selectRaw('count(*) AS pedidos, coalesce(sum(total), 0) AS total')->first();

        return [
            'fecha' => $hoy->toDateString(),
            'pedidos_por_estado' => $porEstado('pedidos', 'created_at'),
            'ventas' => ['pedidos' => (int) ($ventas->pedidos ?? 0), 'total' => number_format((float) ($ventas->total ?? 0), 2, '.', '')],
            'reservas_por_estado' => $porEstado('reservas', 'inicio'),
            'mesas_ocupadas_ahora' => DB::table('reserva_mesa')->where('empresa_id', $empresa->id)->where('activa', true)
                ->whereRaw('periodo @> now()')->distinct()->count('mesa_id'),
            'mesas_activas' => DB::table('mesas')->where('empresa_id', $empresa->id)->where('activa', true)->count(),
        ];
    }

    /**
     * Superadmin: totales por empresa en el periodo (todas las empresas).
     *
     * @return Collection<int, \stdClass>
     */
    public function porEmpresa(CarbonImmutable $desde, CarbonImmutable $hasta): Collection
    {
        $rango = [$desde->utc(), $hasta->utc()];
        $ventas = DB::table('pedidos')->whereIn('estado', array_map(fn (EstadoPedido $e): string => $e->value, self::VENDIDOS))
            ->whereBetween('created_at', $rango)->groupBy('empresa_id')
            ->selectRaw('empresa_id, count(*) AS pedidos, sum(total) AS ventas');
        $reservas = DB::table('reservas')->whereBetween('inicio', $rango)->groupBy('empresa_id')
            ->selectRaw("empresa_id, count(*) AS reservas, count(*) FILTER (WHERE estado = 'no_asistio') AS no_asistio");

        return DB::table('empresas as e')
            ->leftJoinSub($ventas, 'v', 'v.empresa_id', '=', 'e.id')
            ->leftJoinSub($reservas, 'r', 'r.empresa_id', '=', 'e.id')
            ->selectRaw('e.nombre, e.slug, e.activa, coalesce(v.pedidos, 0) AS pedidos, coalesce(v.ventas, 0) AS ventas,
                coalesce(r.reservas, 0) AS reservas, coalesce(r.no_asistio, 0) AS no_asistio')
            ->orderByDesc('ventas')->orderBy('e.nombre')->get();
    }

    private function vendidos(int $empresaId, CarbonImmutable $desde, CarbonImmutable $hasta): Builder
    {
        return DB::table('pedidos')->where('empresa_id', $empresaId)
            ->whereIn('estado', array_map(fn (EstadoPedido $e): string => $e->value, self::VENDIDOS))
            ->whereBetween('created_at', [$desde->utc(), $hasta->utc()]);
    }
}
