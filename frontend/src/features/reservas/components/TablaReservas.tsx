import { EstadoBadge, Table } from '../../../components/ui';
import { formatearFecha, formatearHora } from '../../../utils/formato';
import type { Reserva } from '../types';
import { AccionesReserva } from './AccionesReserva';

export function TablaReservas({
  reservas,
  conFecha = false,
}: {
  reservas: Reserva[];
  conFecha?: boolean;
}) {
  return (
    <Table
      titulo="Reservas"
      filas={reservas}
      claveFila={(r) => r.uuid}
      columnas={[
        { clave: 'codigo', encabezado: 'Reserva', celda: (r) => r.codigo },
        {
          clave: 'hora',
          encabezado: 'Hora',
          celda: (r) => (conFecha ? formatearFecha(r.inicio) : formatearHora(r.inicio)),
        },
        { clave: 'cliente', encabezado: 'Cliente', celda: (r) => r.cliente?.nombre },
        { clave: 'personas', encabezado: 'Personas', celda: (r) => r.personas, numerica: true },
        {
          clave: 'mesas',
          encabezado: 'Mesas',
          celda: (r) => r.mesas?.map((m) => m.numero).join(', ') || '—',
        },
        {
          clave: 'estado',
          encabezado: 'Estado',
          celda: (r) => <EstadoBadge estado={r.estado} etiqueta={r.estado_etiqueta} />,
        },
        {
          clave: 'acciones',
          encabezado: 'Acciones',
          celda: (r) => <AccionesReserva reserva={r} />,
        },
      ]}
    />
  );
}
