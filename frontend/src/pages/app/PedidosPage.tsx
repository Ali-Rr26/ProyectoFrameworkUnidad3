import { useState } from 'react';
import { Link } from 'react-router';
import { PageHeader } from '../../components/layout/PageHeader';
import { Badge, EstadoBadge, Input, QueryState, Select } from '../../components/ui';
import { ROUTES } from '../../constants/routes.constants';
import { PERMISOS } from '../../constants/permisos.constants';
import { AccionesPedido } from '../../features/pedidos/components/AccionesPedido';
import { EntregasRepartidor } from '../../features/pedidos/components/EntregasRepartidor';
import { usePedidos } from '../../features/pedidos/hooks/usePedidos';
import type { EstadoPedido } from '../../features/pedidos/types';
import { useCan } from '../../hooks/useCan';
import { formatearHora, formatearMoneda } from '../../utils/formato';

const COLUMNAS: { estado: EstadoPedido; titulo: string }[] = [
  { estado: 'pendiente', titulo: 'Pendientes' },
  { estado: 'confirmado', titulo: 'Confirmados' },
  { estado: 'en_preparacion', titulo: 'En preparación' },
  { estado: 'listo', titulo: 'Listos' },
  { estado: 'en_camino', titulo: 'En camino' },
];

function Columna({
  estado,
  titulo,
  tipo,
  codigo,
}: {
  estado: EstadoPedido;
  titulo: string;
  tipo?: string;
  codigo?: string;
}) {
  const consulta = usePedidos({ estado, tipo_entrega: tipo, codigo, per_page: 50 });

  return (
    <section
      aria-labelledby={`col-${estado}`}
      className="flex min-w-0 flex-col gap-3 rounded-lg bg-surface-alt p-3"
    >
      <h2 id={`col-${estado}`} className="flex items-center justify-between font-semibold">
        {titulo}
        {consulta.data && <Badge>{consulta.data.meta.total}</Badge>}
      </h2>
      <QueryState consulta={consulta} vacio={(p) => p.data.length === 0} textoVacio="Sin pedidos.">
        {(p) => (
          <ul className="flex flex-col gap-3">
            {p.data.map((pedido) => (
              <li
                key={pedido.uuid}
                className="flex flex-col gap-2 rounded-lg border border-border bg-surface p-3"
              >
                <div className="flex items-center justify-between gap-2">
                  <Link
                    to={ROUTES.app.pedido(pedido.uuid)}
                    className="font-semibold text-link underline"
                  >
                    {pedido.codigo}
                  </Link>
                  <span className="text-sm text-text-muted">
                    {formatearHora(pedido.created_at)}
                  </span>
                </div>
                <div className="flex flex-wrap items-center gap-2 text-sm">
                  <span className="tabular-nums">{formatearMoneda(pedido.total)}</span>
                  <Badge tono={pedido.tipo_entrega === 'domicilio' ? 'info' : 'neutral'}>
                    {pedido.tipo_entrega === 'domicilio' ? 'Domicilio' : 'Retiro'}
                  </Badge>
                  {pedido.pago && (
                    <EstadoBadge
                      estado={pedido.pago.estado}
                      etiqueta={`Pago: ${pedido.pago.estado_etiqueta}`}
                    />
                  )}
                </div>
                <AccionesPedido pedido={pedido} />
              </li>
            ))}
          </ul>
        )}
      </QueryState>
    </section>
  );
}

/** Tablero por columnas de estado; se refresca solo (20 s). El repartidor ve su tabla de entregas. */
export default function PedidosPage() {
  const verTodos = useCan(PERMISOS.pedidosVerTodos);
  const [tipo, setTipo] = useState('');
  const [codigo, setCodigo] = useState('');

  if (!verTodos) {
    return (
      <>
        <PageHeader titulo="Mis entregas" />
        <EntregasRepartidor />
      </>
    );
  }

  return (
    <>
      <PageHeader titulo="Pedidos" />
      <div className="mb-4 grid gap-4 md:max-w-xl md:grid-cols-2">
        <Select
          label="Entrega"
          value={tipo}
          onChange={(e) => setTipo(e.target.value)}
          opciones={[
            { valor: '', etiqueta: 'Todas' },
            { valor: 'retiro', etiqueta: 'Retiro' },
            { valor: 'domicilio', etiqueta: 'Domicilio' },
          ]}
        />
        <Input
          label="Buscar por código"
          value={codigo}
          onChange={(e) => setCodigo(e.target.value.trim())}
        />
      </div>
      <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        {COLUMNAS.map((c) => (
          <Columna key={c.estado} {...c} tipo={tipo || undefined} codigo={codigo || undefined} />
        ))}
      </div>
    </>
  );
}
