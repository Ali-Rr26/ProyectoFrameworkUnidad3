import type { HistorialItem } from '../../types/api';
import { etiquetaEstado } from '../../utils/estados';
import { Timeline } from './Timeline';

/** Línea de tiempo de estados (pedidos y reservas). */
export function HistorialTimeline({ historial }: { historial: HistorialItem[] }) {
  return (
    <Timeline
      eventos={historial.map((h, i) => ({
        clave: `${i}-${h.a}`,
        titulo: etiquetaEstado(h.a),
        fecha: h.fecha,
        detalle: h.motivo ?? undefined,
      }))}
    />
  );
}
