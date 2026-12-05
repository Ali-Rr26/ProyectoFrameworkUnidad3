import type { ReactNode } from 'react';

interface EmptyStateProps {
  titulo: string;
  descripcion?: string;
  accion?: ReactNode;
}

export function EmptyState({ titulo, descripcion, accion }: EmptyStateProps) {
  return (
    <div className="flex flex-col items-center gap-2 rounded-lg border border-dashed border-border-input bg-surface p-8 text-center">
      <p className="font-semibold text-text">{titulo}</p>
      {descripcion && <p className="text-sm text-text-muted">{descripcion}</p>}
      {accion && <div className="mt-2">{accion}</div>}
    </div>
  );
}
