import { useState } from 'react';
import { useParams } from 'react-router';
import { PageHeader } from '../../components/layout/PageHeader';
import { Button, EstadoBadge, HistorialTimeline, QueryState, Select } from '../../components/ui';
import { PERMISOS } from '../../constants/permisos.constants';
import { QUERY_KEYS } from '../../constants/query-keys.constants';
import { AccionesPedido } from '../../features/pedidos/components/AccionesPedido';
import { ResumenPedido } from '../../features/pedidos/components/ResumenPedido';
import { usePedido } from '../../features/pedidos/hooks/usePedidos';
import { useRepartidores } from '../../features/personal/hooks/useUsuarios';
import type { Pedido } from '../../features/pedidos/types';
import { useCan } from '../../hooks/useCan';
import { useMutacion } from '../../hooks/useMutacion';
import { useToast } from '../../hooks/useToast';
import { asignarRepartidor } from '../../services/pedidos.service';
import { descargarArchivo } from '../../utils/descargar';
import { mensajeDeError } from '../../utils/errores';

function AsignarRepartidor({ pedido }: { pedido: Pedido }) {
  const repartidores = useRepartidores();
  const [elegido, setElegido] = useState(pedido.repartidor?.uuid ?? '');
  const asignar = useMutacion(() => asignarRepartidor(pedido.uuid, elegido), {
    invalidar: [QUERY_KEYS.pedidos],
    exito: 'Repartidor asignado.',
  });

  return (
    <div className="flex flex-col gap-2 rounded-lg border border-border bg-surface p-4">
      <Select
        label="Repartidor"
        placeholder="Elija un repartidor"
        value={elegido}
        onChange={(e) => setElegido(e.target.value)}
        opciones={(repartidores.data ?? []).map((u) => ({ valor: u.uuid, etiqueta: u.nombre }))}
      />
      <Button
        size="sm"
        disabled={!elegido}
        cargando={asignar.isPending}
        onClick={() => asignar.mutate(undefined)}
      >
        Asignar
      </Button>
    </div>
  );
}

export default function PedidoPage() {
  const { uuid = '' } = useParams();
  const consulta = usePedido(uuid);
  const puedeAsignar = useCan(PERMISOS.pedidosProcesar);
  const { mostrar } = useToast();

  return (
    <QueryState consulta={consulta}>
      {(p) => (
        <>
          <PageHeader
            titulo={`Pedido ${p.codigo}`}
            descripcion={<EstadoBadge estado={p.estado} etiqueta={p.estado_etiqueta} />}
            acciones={
              <>
                {['confirmado', 'entregado'].includes(p.estado) && (
                  <Button
                    variant="secondary"
                    onClick={() =>
                      descargarArchivo(
                        `/app/pedidos/${p.uuid}/comprobante-pdf`,
                        `pedido-${p.codigo}.pdf`,
                      ).catch((e: unknown) => mostrar(mensajeDeError(e), 'danger'))
                    }
                  >
                    PDF
                  </Button>
                )}
                <AccionesPedido pedido={p} />
              </>
            }
          />
          <div className="grid gap-6 lg:grid-cols-2">
            <div className="flex flex-col gap-4">
              {p.cliente && (
                <p className="text-sm">
                  <span className="font-medium">{p.cliente.nombre}</span> · {p.cliente.email}
                  {p.cliente.telefono && ` · ${p.cliente.telefono}`}
                </p>
              )}
              <ResumenPedido pedido={p} />
              {p.pago && (
                <p className="flex flex-wrap items-center gap-2 text-sm">
                  Pago ({p.pago.metodo}):{' '}
                  <EstadoBadge estado={p.pago.estado} etiqueta={p.pago.estado_etiqueta} />
                </p>
              )}
              {p.repartidor && <p className="text-sm">Repartidor: {p.repartidor.nombre}</p>}
              {puedeAsignar &&
                p.tipo_entrega === 'domicilio' &&
                ['confirmado', 'en_preparacion', 'listo'].includes(p.estado) && (
                  <AsignarRepartidor pedido={p} />
                )}
            </div>
            <section aria-labelledby="historial-pedido">
              <h2 id="historial-pedido" className="mb-3 font-semibold">
                Historial
              </h2>
              <HistorialTimeline historial={p.historial ?? []} />
            </section>
          </div>
        </>
      )}
    </QueryState>
  );
}
