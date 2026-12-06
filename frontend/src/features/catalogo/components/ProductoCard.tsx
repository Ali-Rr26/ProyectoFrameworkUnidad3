import type { ReactNode } from 'react';
import { Badge } from '../../../components/ui';
import { formatearMoneda } from '../../../utils/formato';
import type { Producto } from '../types';

export function ProductoCard({ producto, accion }: { producto: Producto; accion?: ReactNode }) {
  return (
    <article className="flex h-full flex-col overflow-hidden rounded-lg border border-border bg-surface">
      {producto.imagen_url && (
        <img
          src={producto.imagen_url}
          alt=""
          loading="lazy"
          className="aspect-video w-full max-w-full object-cover"
        />
      )}
      <div className="flex flex-1 flex-col gap-2 p-4">
        <h3 className="line-clamp-2 font-semibold text-text" title={producto.nombre}>
          {producto.nombre}
        </h3>
        {producto.descripcion && (
          <p className="line-clamp-2 text-sm text-text-muted">{producto.descripcion}</p>
        )}
        <div className="mt-auto flex flex-wrap items-center justify-between gap-2">
          <span className="font-semibold tabular-nums">{formatearMoneda(producto.precio)}</span>
          {producto.agotado ? <Badge tono="danger">Agotado</Badge> : accion}
        </div>
      </div>
    </article>
  );
}
