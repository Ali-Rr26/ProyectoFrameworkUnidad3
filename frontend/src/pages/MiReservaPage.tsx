import { useState } from 'react';
import { useParams } from 'react-router';
import { PageHeader } from '../components/layout/PageHeader';
import { Button, ConfirmModal, EstadoBadge, HistorialTimeline, QueryState } from '../components/ui';
import { QUERY_KEYS } from '../constants/query-keys.constants';
import { useMiReserva } from '../features/reservas/hooks/useReservas';
import { useMutacion } from '../hooks/useMutacion';
import { cancelarMiReserva } from '../services/reservas.service';
import { formatearFecha, formatearHora } from '../utils/formato';

export default function MiReservaPage() {
  const { uuid = '' } = useParams();
  const consulta = useMiReserva(uuid);
  const [confirmando, setConfirmando] = useState(false);
  const cancelar = useMutacion(() => cancelarMiReserva(uuid), {
    invalidar: [QUERY_KEYS.miReserva(uuid), QUERY_KEYS.misReservas],
    exito: 'Reserva cancelada.',
    alTerminar: () => setConfirmando(false),
  });

  return (
    <QueryState consulta={consulta}>
      {(r) => (
        <>
          <PageHeader
            titulo={`Reserva ${r.codigo}`}
            descripcion={
              <div className="flex flex-wrap items-center gap-2">
                <EstadoBadge estado={r.estado} etiqueta={r.estado_etiqueta} />
                {r.empresa?.nombre}
              </div>
            }
            acciones={
              r.puede_cancelar && (
                <Button variant="danger" onClick={() => setConfirmando(true)}>
                  Cancelar reserva
                </Button>
              )
            }
          />
          <div className="grid gap-6 lg:grid-cols-2">
            <dl className="grid grid-cols-[auto_1fr] gap-x-4 gap-y-2 rounded-lg border border-border bg-surface p-4 text-sm">
              <dt className="text-text-muted">Fecha</dt>
              <dd>
                {formatearFecha(r.inicio)} – {formatearHora(r.fin)}
              </dd>
              <dt className="text-text-muted">Personas</dt>
              <dd>{r.personas}</dd>
              {r.mesas && r.mesas.length > 0 && (
                <>
                  <dt className="text-text-muted">Mesa</dt>
                  <dd>{r.mesas.map((m) => m.numero).join(', ')}</dd>
                </>
              )}
              {r.notas && (
                <>
                  <dt className="text-text-muted">Notas</dt>
                  <dd>{r.notas}</dd>
                </>
              )}
            </dl>
            <section aria-labelledby="historial-reserva">
              <h2 id="historial-reserva" className="mb-3 font-semibold">
                Seguimiento
              </h2>
              <HistorialTimeline historial={r.historial ?? []} />
            </section>
          </div>
          <ConfirmModal
            abierto={confirmando}
            titulo="Cancelar reserva"
            peligro
            textoConfirmar="Cancelar reserva"
            cargando={cancelar.isPending}
            onConfirmar={() => cancelar.mutate(undefined)}
            onCerrar={() => setConfirmando(false)}
          >
            <p>¿Desea cancelar la reserva {r.codigo}?</p>
          </ConfirmModal>
        </>
      )}
    </QueryState>
  );
}
