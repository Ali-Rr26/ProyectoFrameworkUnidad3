import type { ReactNode } from 'react';
import { formatearFecha } from '../../utils/formato';

export interface EventoTimeline {
  clave: string;
  titulo: string;
  fecha: string;
  detalle?: ReactNode;
}

/** Línea de tiempo vertical (historial de estados de pedidos y reservas). */
export function Timeline({ eventos }: { eventos: EventoTimeline[] }) {
  return (
    <ol className="relative ms-3 border-s border-border-input">
      {eventos.map((e) => (
        <li key={e.clave} className="ms-5 pb-5 last:pb-0">
          <span
            aria-hidden="true"
            className="absolute -start-1.5 mt-1.5 size-3 rounded-full border-2 border-surface bg-primary"
          />
          <p className="font-medium text-text">{e.titulo}</p>
          <time dateTime={e.fecha} className="text-sm text-text-muted">
            {formatearFecha(e.fecha)}
          </time>
          {e.detalle && <div className="mt-1 text-sm text-text">{e.detalle}</div>}
        </li>
      ))}
    </ol>
  );
}
