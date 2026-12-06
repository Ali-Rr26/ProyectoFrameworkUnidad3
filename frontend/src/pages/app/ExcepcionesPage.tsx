import { PageHeader } from '../../components/layout/PageHeader';
import { QueryState } from '../../components/ui';
import { PERMISOS } from '../../constants/permisos.constants';
import { TablaPagos } from '../../features/pagos/components/TablaPagos';
import { TablaReservas } from '../../features/reservas/components/TablaReservas';
import { useReservas } from '../../features/reservas/hooks/useReservas';
import { useCan } from '../../hooks/useCan';

function ReservasPorAprobar() {
  const consulta = useReservas({ estado: 'pendiente' });
  return (
    <QueryState
      consulta={consulta}
      vacio={(p) => p.data.length === 0}
      textoVacio="No hay reservas por aprobar."
    >
      {(p) => <TablaReservas reservas={p.data} conFecha />}
    </QueryState>
  );
}

/** Bandeja del Supervisor: reservas de grupos grandes por aprobar y reembolsos pendientes. */
export default function ExcepcionesPage() {
  const aprueba = useCan(PERMISOS.reservasAprobar);
  const reembolsa = useCan(PERMISOS.pagosReembolsar);

  return (
    <>
      <PageHeader titulo="Bandeja de excepciones" />
      <div className="flex flex-col gap-8">
        {aprueba && (
          <section aria-labelledby="exc-reservas" className="flex flex-col gap-3">
            <h2 id="exc-reservas" className="text-lg font-semibold">
              Reservas por aprobar
            </h2>
            <ReservasPorAprobar />
          </section>
        )}
        {reembolsa && (
          <section aria-labelledby="exc-reembolsos" className="flex flex-col gap-3">
            <h2 id="exc-reembolsos" className="text-lg font-semibold">
              Reembolsos pendientes
            </h2>
            <TablaPagos estado="por_reembolsar" />
          </section>
        )}
      </div>
    </>
  );
}
