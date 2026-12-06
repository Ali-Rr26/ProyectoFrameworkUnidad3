import { PageHeader } from '../../components/layout/PageHeader';
import { EstadoBadge, QueryState } from '../../components/ui';
import { useReporte } from '../../features/reportes/hooks/useReportes';
import type { ReporteHoy } from '../../features/reportes/types';
import { formatearMoneda } from '../../utils/formato';

function Tarjeta({ titulo, valor }: { titulo: string; valor: string | number }) {
  return (
    <div className="rounded-lg border border-border bg-surface p-4">
      <p className="text-sm text-text-muted">{titulo}</p>
      <p className="text-2xl font-bold tabular-nums">{valor}</p>
    </div>
  );
}

/** Reporte del turno (Supervisor): se refresca cada minuto. */
export default function HoyPage() {
  const consulta = useReporte<ReporteHoy>('/app/reportes/hoy', {}, 60_000);

  return (
    <>
      <PageHeader titulo="Resumen del día" />
      <QueryState consulta={consulta}>
        {(r) => (
          <div className="flex flex-col gap-6">
            <div className="grid gap-4 sm:grid-cols-3">
              <Tarjeta titulo="Pedidos vendidos" valor={r.ventas.pedidos} />
              <Tarjeta titulo="Ventas" valor={formatearMoneda(r.ventas.total)} />
              <Tarjeta
                titulo="Mesas ocupadas"
                valor={`${r.mesas_ocupadas_ahora} / ${r.mesas_activas}`}
              />
            </div>
            <div className="grid gap-6 md:grid-cols-2">
              {[
                { titulo: 'Pedidos por estado', filas: r.pedidos_por_estado },
                { titulo: 'Reservas por estado', filas: r.reservas_por_estado },
              ].map((bloque) => (
                <section
                  key={bloque.titulo}
                  className="rounded-lg border border-border bg-surface p-4"
                >
                  <h2 className="mb-3 font-semibold">{bloque.titulo}</h2>
                  {bloque.filas.length === 0 ? (
                    <p className="text-sm text-text-muted">Sin movimientos hoy.</p>
                  ) : (
                    <ul className="flex flex-col gap-2">
                      {bloque.filas.map((f) => (
                        <li key={f.estado} className="flex items-center justify-between">
                          <EstadoBadge estado={f.estado} />
                          <span className="font-semibold tabular-nums">{f.total}</span>
                        </li>
                      ))}
                    </ul>
                  )}
                </section>
              ))}
            </div>
          </div>
        )}
      </QueryState>
    </>
  );
}
