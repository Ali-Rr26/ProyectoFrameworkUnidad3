import type { ReactNode } from 'react';

interface PageHeaderProps {
  titulo: string;
  descripcion?: ReactNode;
  acciones?: ReactNode;
}

/** Único título (h1) de cada pantalla. */
export function PageHeader({ titulo, descripcion, acciones }: PageHeaderProps) {
  return (
    <header className="mb-6 flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
      <div className="min-w-0">
        <h1 className="text-2xl font-bold text-text">{titulo}</h1>
        {descripcion && <div className="mt-1 text-text-muted">{descripcion}</div>}
      </div>
      {acciones && <div className="flex flex-wrap gap-2">{acciones}</div>}
    </header>
  );
}
