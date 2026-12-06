import { useState } from 'react';
import { useParams } from 'react-router';
import { PageHeader } from '../components/layout/PageHeader';
import { Button, ConfirmModal, EstadoBadge, HistorialTimeline, QueryState } from '../components/ui';
import { QUERY_KEYS } from '../constants/query-keys.constants';
import { PagoTarjeta } from '../features/pedidos/components/PagoTarjeta';
import { ResumenPedido } from '../features/pedidos/components/ResumenPedido';
import { SubirComprobante } from '../features/pedidos/components/SubirComprobante';
import { useMiPedido } from '../features/pedidos/hooks/usePedidos';
import { useMutacion } from '../hooks/useMutacion';
import { useToast } from '../hooks/useToast';
import { cancelarMiPedido } from '../services/pedidos.service';
import { descargarArchivo } from '../utils/descargar';
import { mensajeDeError } from '../utils/errores';

const PAGABLE = ['pendiente', 'rechazado'];

/** Detalle del pedido del cliente: línea de tiempo, pago, cancelación y comprobante PDF. */
export default function MiPedidoPage() {
  const { uuid = '' } = useParams();
  const consulta = useMiPedido(uuid);
  const { mostrar } = useToast();
  const [confirmando, setConfirmando] = useState(false);
  const cancelar = useMutacion(() => cancelarMiPedido(uuid), {
    invalidar: [QUERY_KEYS.miPedido(uuid), QUERY_KEYS.misPedidos],
    exito: 'Pedido cancelado.',
    alTerminar: () => setConfirmando(false),
  });

  return (
    <QueryState consulta={consulta}>
      {(p) => {
        const pago = p.pago;
        const pagable = p.estado === 'pendiente' && pago && PAGABLE.includes(pago.estado);
        return (
          <>
            <PageHeader
              titulo={`Pedido ${p.codigo}`}
              descripcion={
                <div className="flex flex-wrap items-center gap-2">
                  <EstadoBadge estado={p.estado} etiqueta={p.estado_etiqueta} />
                  {p.empresa?.nombre}
                </div>
              }
              acciones={
                <>
                  {['confirmado', 'entregado'].includes(p.estado) && (
                    <Button
                      variant="secondary"
                      onClick={() =>
                        descargarArchivo(
                          `/cliente/pedidos/${p.uuid}/comprobante-pdf`,
                          `pedido-${p.codigo}.pdf`,
                        ).catch((e: unknown) => mostrar(mensajeDeError(e), 'danger'))
                      }
                    >
                      Descargar PDF
                    </Button>
                  )}
                  {p.puede_cancelar && (
                    <Button variant="danger" onClick={() => setConfirmando(true)}>
                      Cancelar pedido
                    </Button>
                  )}
                </>
              }
            />
            <div className="grid gap-6 lg:grid-cols-2">
              <div className="flex flex-col gap-4">
                <ResumenPedido pedido={p} />
                {pago && (
                  <section
                    aria-labelledby="pago-titulo"
                    className="flex flex-col gap-3 rounded-lg border border-border bg-surface p-4"
                  >
                    <h2
                      id="pago-titulo"
                      className="flex flex-wrap items-center gap-2 font-semibold"
                    >
                      Pago <EstadoBadge estado={pago.estado} etiqueta={pago.estado_etiqueta} />
                    </h2>
                    {pago.motivo_rechazo && (
                      <p className="text-sm text-danger">{pago.motivo_rechazo}</p>
                    )}
                    {pagable && pago.metodo === 'tarjeta' && <PagoTarjeta pedido={p.uuid} />}
                    {pagable && pago.metodo === 'transferencia' && (
                      <SubirComprobante pedido={p.uuid} />
                    )}
                    {pago.metodo === 'efectivo' && (
                      <p className="text-sm text-text-muted">
                        Pague en efectivo al recibir su pedido.
                      </p>
                    )}
                  </section>
                )}
              </div>
              <section aria-labelledby="historial-titulo">
                <h2 id="historial-titulo" className="mb-3 font-semibold">
                  Seguimiento
                </h2>
                <HistorialTimeline historial={p.historial ?? []} />
              </section>
            </div>
            <ConfirmModal
              abierto={confirmando}
              titulo="Cancelar pedido"
              peligro
              textoConfirmar="Cancelar pedido"
              cargando={cancelar.isPending}
              onConfirmar={() => cancelar.mutate(undefined)}
              onCerrar={() => setConfirmando(false)}
            >
              <p>¿Desea cancelar el pedido {p.codigo}? Esta acción no se puede deshacer.</p>
            </ConfirmModal>
          </>
        );
      }}
    </QueryState>
  );
}
