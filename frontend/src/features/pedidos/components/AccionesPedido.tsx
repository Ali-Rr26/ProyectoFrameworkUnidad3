import { useState } from 'react';
import { Button, ConfirmModal } from '../../../components/ui';
import { QUERY_KEYS } from '../../../constants/query-keys.constants';
import { useAuth } from '../../../hooks/useAuth';
import { tieneAlguno } from '../../../hooks/useCan';
import { useMutacion } from '../../../hooks/useMutacion';
import { ejecutarAccionPedido } from '../../../services/pedidos.service';
import { accionesPedido } from '../acciones';
import type { DefinicionAccion } from '../acciones';
import type { Pedido } from '../types';

/** Botones de transición visibles según estado y permisos; los irreversibles se confirman. */
export function AccionesPedido({ pedido }: { pedido: Pedido }) {
  const { usuario } = useAuth();
  const [pendiente, setPendiente] = useState<DefinicionAccion | null>(null);
  const mutacion = useMutacion(
    ({ accion, motivo }: { accion: DefinicionAccion; motivo?: string }) =>
      ejecutarAccionPedido(pedido.uuid, accion.accion, motivo),
    {
      invalidar: [QUERY_KEYS.pedidos],
      exito: (p) => `Pedido ${p.codigo}: ${p.estado_etiqueta}.`,
      alTerminar: () => setPendiente(null),
    },
  );
  const acciones = accionesPedido(pedido).filter((a) => tieneAlguno(usuario, a.permisos));

  if (acciones.length === 0) return null;

  return (
    <div className="flex flex-wrap gap-2">
      {acciones.map((a) => (
        <Button
          key={a.accion}
          size="sm"
          variant={a.peligro ? 'danger' : 'primary'}
          cargando={mutacion.isPending && mutacion.variables?.accion.accion === a.accion}
          onClick={() => (a.peligro || a.motivo ? setPendiente(a) : mutacion.mutate({ accion: a }))}
        >
          {a.etiqueta}
        </Button>
      ))}
      <ConfirmModal
        abierto={pendiente !== null}
        titulo={`${pendiente?.etiqueta ?? ''} pedido ${pedido.codigo}`}
        pideMotivo={pendiente?.motivo}
        peligro
        textoConfirmar={pendiente?.etiqueta}
        cargando={mutacion.isPending}
        onConfirmar={(motivo) => pendiente && mutacion.mutate({ accion: pendiente, motivo })}
        onCerrar={() => setPendiente(null)}
      >
        <p>Esta acción queda registrada en la auditoría.</p>
      </ConfirmModal>
    </div>
  );
}
