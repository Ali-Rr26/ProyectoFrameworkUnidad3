import { formatearMoneda } from '../../../utils/formato';
import type { Pedido } from '../types';

/** Ítems y totales (calculados por el backend). */
export function ResumenPedido({ pedido }: { pedido: Pedido }) {
  return (
    <dl className="flex flex-col gap-2 rounded-lg border border-border bg-surface p-4 text-sm">
      {pedido.items?.map((i) => (
        <div key={i.producto.uuid} className="flex justify-between gap-3">
          <dt className="min-w-0 truncate" title={i.producto.nombre}>
            {i.cantidad} × {i.producto.nombre}
          </dt>
          <dd className="tabular-nums">{formatearMoneda(i.subtotal)}</dd>
        </div>
      ))}
      {Number(pedido.costo_envio) > 0 && (
        <div className="flex justify-between text-text-muted">
          <dt>Envío</dt>
          <dd className="tabular-nums">{formatearMoneda(pedido.costo_envio)}</dd>
        </div>
      )}
      <div className="flex justify-between border-t border-border pt-2 font-semibold">
        <dt>Total</dt>
        <dd className="tabular-nums">{formatearMoneda(pedido.total)}</dd>
      </div>
      {pedido.direccion_entrega && (
        <div className="text-text-muted">
          <dt className="sr-only">Entrega</dt>
          <dd>
            {pedido.direccion_entrega.alias}: {pedido.direccion_entrega.calle}
          </dd>
        </div>
      )}
      {pedido.notas && (
        <div className="text-text-muted">
          <dt className="sr-only">Notas</dt>
          <dd>{pedido.notas}</dd>
        </div>
      )}
    </dl>
  );
}
