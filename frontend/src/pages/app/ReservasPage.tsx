import { useState } from 'react';
import { PageHeader } from '../../components/layout/PageHeader';
import { Input, QueryState, Select } from '../../components/ui';
import { TablaReservas } from '../../features/reservas/components/TablaReservas';
import { useReservas } from '../../features/reservas/hooks/useReservas';
import { hoyISO } from '../../utils/fechas';

const ESTADOS = [
  { valor: '', etiqueta: 'Todos' },
  { valor: 'pendiente', etiqueta: 'Pendientes' },
  { valor: 'confirmada', etiqueta: 'Confirmadas' },
  { valor: 'en_curso', etiqueta: 'En curso' },
  { valor: 'completada', etiqueta: 'Completadas' },
  { valor: 'no_asistio', etiqueta: 'No asistió' },
  { valor: 'cancelada', etiqueta: 'Canceladas' },
];

/** Reservas del día (por defecto hoy) con check-in, completar y no asistió. */
export default function ReservasPage() {
  const [fecha, setFecha] = useState(hoyISO);
  const [estado, setEstado] = useState('');
  const consulta = useReservas({ fecha, estado: estado || undefined });

  return (
    <>
      <PageHeader titulo="Reservas" />
      <div className="mb-4 grid gap-4 md:max-w-xl md:grid-cols-2">
        <Input label="Fecha" type="date" value={fecha} onChange={(e) => setFecha(e.target.value)} />
        <Select
          label="Estado"
          value={estado}
          onChange={(e) => setEstado(e.target.value)}
          opciones={ESTADOS}
        />
      </div>
      <QueryState
        consulta={consulta}
        vacio={(p) => p.data.length === 0}
        textoVacio="No hay reservas para esa fecha."
      >
        {(p) => <TablaReservas reservas={p.data} />}
      </QueryState>
    </>
  );
}
