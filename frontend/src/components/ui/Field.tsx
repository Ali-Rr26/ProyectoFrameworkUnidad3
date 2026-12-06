import type { ReactNode } from 'react';

interface FieldProps {
  id: string;
  label: string;
  error?: string;
  ayuda?: string;
  /** Etiqueta solo para lectores de pantalla (p. ej. campos dentro de una tabla). */
  etiquetaOculta?: boolean;
  children: ReactNode;
}

/** Etiqueta, ayuda y error comunes a Input y Select (no se exporta fuera de ui/). */
export function Field({ id, label, error, ayuda, etiquetaOculta = false, children }: FieldProps) {
  return (
    <div className="flex flex-col gap-1">
      <label htmlFor={id} className={etiquetaOculta ? 'sr-only' : 'text-sm font-medium text-text'}>
        {label}
      </label>
      {children}
      {ayuda && !error && (
        <p id={`${id}-ayuda`} className="text-sm text-text-muted">
          {ayuda}
        </p>
      )}
      {error && (
        <p id={`${id}-error`} role="alert" className="text-sm text-danger">
          {error}
        </p>
      )}
    </div>
  );
}
