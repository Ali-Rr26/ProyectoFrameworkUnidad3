import { useState } from 'react';
import { Link } from 'react-router';
import { PageHeader } from '../components/layout/PageHeader';
import { EstadoBadge, Pagination, QueryState, Table } from '../components/ui';
import { ROUTES } from '../constants/routes.constants';
import { useMisPedidos } from '../features/pedidos/hooks/usePedidos';
import { formatearFecha, formatearMoneda } from '../utils/formato';

export default function MisPedidosPage() {
  const [pagina, setPagina] = useState(1);
  const consulta = useMisPedidos(pagina);

  return (
    <>
      <PageHeader titulo="Mis pedidos" />
      <QueryState
        consulta={consulta}
        vacio={(p) => p.data.length === 0}
        textoVacio="Aún no tiene pedidos."
      >
        {(p) => (
          <>
            <Table
              titulo="Mis pedidos"
              filas={p.data}
              claveFila={(f) => f.uuid}
              columnas={[
                {
                  clave: 'codigo',
                  encabezado: 'Pedido',
                  celda: (f) => (
                    <Link to={ROUTES.miPedido(f.uuid)} className="font-medium text-link underline">
                      {f.codigo}
                    </Link>
                  ),
                },
                { clave: 'empresa', encabezado: 'Cafetería', celda: (f) => f.empresa?.nombre },
                { clave: 'fecha', encabezado: 'Fecha', celda: (f) => formatearFecha(f.created_at) },
                {
                  clave: 'estado',
                  encabezado: 'Estado',
                  celda: (f) => <EstadoBadge estado={f.estado} etiqueta={f.estado_etiqueta} />,
                },
                {
                  clave: 'total',
                  encabezado: 'Total',
                  celda: (f) => formatearMoneda(f.total),
                  numerica: true,
                },
              ]}
            />
            <Pagination
              pagina={p.meta.current_page}
              ultima={p.meta.last_page}
              onCambiar={setPagina}
            />
          </>
        )}
      </QueryState>
    </>
  );
}
