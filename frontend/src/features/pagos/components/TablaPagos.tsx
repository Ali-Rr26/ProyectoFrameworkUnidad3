import { useState } from 'react';
import { Link } from 'react-router';
import {
  Button,
  ConfirmModal,
  EstadoBadge,
  Pagination,
  QueryState,
  Table,
} from '../../../components/ui';
import { QUERY_KEYS } from '../../../constants/query-keys.constants';
import { ROUTES } from '../../../constants/routes.constants';
import { useMutacion } from '../../../hooks/useMutacion';
import { useToast } from '../../../hooks/useToast';
import { resolverPago } from '../../../services/pedidos.service';
import { abrirArchivo } from '../../../utils/descargar';
import { mensajeDeError } from '../../../utils/errores';
import { formatearFecha, formatearMoneda } from '../../../utils/formato';
import { usePagos } from '../../pedidos/hooks/usePedidos';
import type { Pago } from '../types';

type Accion = 'aprobar' | 'rechazar' | 'reembolsar';

const ETIQUETAS: Record<Accion, string> = {
  aprobar: 'Aprobar',
  rechazar: 'Rechazar',
  reembolsar: 'Reembolsar',
};

/** Pagos por estado: `en_revision` (verificar transferencias) o `por_reembolsar`. */
export function TablaPagos({ estado }: { estado: 'en_revision' | 'por_reembolsar' }) {
  const [pagina, setPagina] = useState(1);
  const consulta = usePagos(estado, pagina);
  const [pendiente, setPendiente] = useState<{ pago: Pago; accion: Accion } | null>(null);
  const { mostrar } = useToast();
  const resolver = useMutacion(
    ({ pago, accion, motivo }: { pago: Pago; accion: Accion; motivo?: string }) =>
      resolverPago(pago.uuid, accion, motivo),
    {
      invalidar: [QUERY_KEYS.pagos, QUERY_KEYS.pedidos],
      exito: (p) => `Pago: ${p.estado_etiqueta}.`,
      alTerminar: () => setPendiente(null),
    },
  );
  const acciones: Accion[] = estado === 'en_revision' ? ['aprobar', 'rechazar'] : ['reembolsar'];

  return (
    <QueryState
      consulta={consulta}
      vacio={(p) => p.data.length === 0}
      textoVacio="No hay pagos pendientes."
    >
      {(p) => (
        <>
          <Table
            titulo="Pagos"
            filas={p.data}
            claveFila={(f) => f.uuid}
            columnas={[
              {
                clave: 'pedido',
                encabezado: 'Pedido',
                celda: (f) =>
                  f.pedido && (
                    <Link to={ROUTES.app.pedido(f.pedido.uuid)} className="text-link underline">
                      {f.pedido.codigo}
                    </Link>
                  ),
              },
              { clave: 'metodo', encabezado: 'Método', celda: (f) => f.metodo },
              {
                clave: 'estado',
                encabezado: 'Estado',
                celda: (f) => <EstadoBadge estado={f.estado} etiqueta={f.estado_etiqueta} />,
              },
              { clave: 'fecha', encabezado: 'Fecha', celda: (f) => formatearFecha(f.created_at) },
              {
                clave: 'monto',
                encabezado: 'Monto',
                celda: (f) => formatearMoneda(f.monto),
                numerica: true,
              },
              {
                clave: 'acciones',
                encabezado: 'Acciones',
                celda: (f) => (
                  <div className="flex flex-wrap justify-end gap-2 md:justify-start">
                    {f.tiene_comprobante && (
                      <Button
                        size="sm"
                        variant="secondary"
                        onClick={() =>
                          abrirArchivo(`/app/pagos/${f.uuid}/comprobante`).catch((e: unknown) =>
                            mostrar(mensajeDeError(e), 'danger'),
                          )
                        }
                      >
                        Comprobante
                      </Button>
                    )}
                    {acciones.map((a) => (
                      <Button
                        key={a}
                        size="sm"
                        variant={a === 'aprobar' ? 'primary' : 'danger'}
                        onClick={() => setPendiente({ pago: f, accion: a })}
                      >
                        {ETIQUETAS[a]}
                      </Button>
                    ))}
                  </div>
                ),
              },
            ]}
          />
          <Pagination
            pagina={p.meta.current_page}
            ultima={p.meta.last_page}
            onCambiar={setPagina}
          />
          <ConfirmModal
            abierto={pendiente !== null}
            titulo={`${pendiente ? ETIQUETAS[pendiente.accion] : ''} pago ${pendiente?.pago.pedido?.codigo ?? ''}`}
            pideMotivo={pendiente?.accion !== 'aprobar'}
            peligro={pendiente?.accion !== 'aprobar'}
            textoConfirmar={pendiente ? ETIQUETAS[pendiente.accion] : undefined}
            cargando={resolver.isPending}
            onConfirmar={(motivo) => pendiente && resolver.mutate({ ...pendiente, motivo })}
            onCerrar={() => setPendiente(null)}
          >
            <p>Monto: {pendiente && formatearMoneda(pendiente.pago.monto)}</p>
          </ConfirmModal>
        </>
      )}
    </QueryState>
  );
}
