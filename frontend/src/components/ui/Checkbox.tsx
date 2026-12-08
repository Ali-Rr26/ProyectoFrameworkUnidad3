import type { ComponentProps } from 'react';

type CheckboxProps = ComponentProps<'input'> & {
  label: string;
  /** Etiqueta solo para lectores de pantalla (p. ej. selección de filas en una tabla). */
  etiquetaOculta?: boolean;
};

export function Checkbox({ label, etiquetaOculta = false, ...props }: CheckboxProps) {
  return (
    <label className="flex min-h-11 min-w-11 items-center gap-2 text-sm">
      <input type="checkbox" className="size-5 accent-primary" {...props} />
      <span className={etiquetaOculta ? 'sr-only' : undefined}>{label}</span>
    </label>
  );
}
