import { useState } from 'react';
import { Link } from 'react-router';
import { PageHeader } from '../components/layout/PageHeader';
import { EstadoBadge, Pagination, QueryState, Table } from '../components/ui';
import { ROUTES } from '../constants/routes.constants';
import { useMisReservas } from '../features/reservas/hooks/useReservas';
import { formatearFecha } from '../utils/formato';

export default function MisReservasPage() {
  const [pagina, setPagina] = useState(1);
  const consulta = useMisReservas(pagina);

  return (
    <>
      <PageHeader titulo="Mis reservas" />
      <QueryState
        consulta={consulta}
        vacio={(p) => p.data.length === 0}
        textoVacio="Aún no tiene reservas."
      >
        {(p) => (
          <>
            <Table
              titulo="Mis reservas"
              filas={p.data}
              claveFila={(f) => f.uuid}
              columnas={[
                {
                  clave: 'codigo',
                  encabezado: 'Reserva',
                  celda: (f) => (
                    <Link to={ROUTES.miReserva(f.uuid)} className="font-medium text-link underline">
                      {f.codigo}
                    </Link>
                  ),
                },
                { clave: 'empresa', encabezado: 'Cafetería', celda: (f) => f.empresa?.nombre },
                { clave: 'inicio', encabezado: 'Fecha', celda: (f) => formatearFecha(f.inicio) },
                {
                  clave: 'personas',
                  encabezado: 'Personas',
                  celda: (f) => f.personas,
                  numerica: true,
                },
                {
                  clave: 'estado',
                  encabezado: 'Estado',
                  celda: (f) => <EstadoBadge estado={f.estado} etiqueta={f.estado_etiqueta} />,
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
