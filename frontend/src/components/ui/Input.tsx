import { useId } from 'react';
import type { ComponentProps } from 'react';
import { cn } from '../../utils/cn';
import { CLASES_CAMPO, describedBy } from './campo';
import { Field } from './Field';

export interface InputProps extends ComponentProps<'input'> {
  label: string;
  error?: string;
  ayuda?: string;
  etiquetaOculta?: boolean;
}

export function Input({
  label,
  error,
  ayuda,
  etiquetaOculta,
  id,
  className,
  ...props
}: InputProps) {
  const generado = useId();
  const campo = id ?? generado;

  return (
    <Field id={campo} label={label} error={error} ayuda={ayuda} etiquetaOculta={etiquetaOculta}>
      <input
        id={campo}
        aria-invalid={error ? true : undefined}
        aria-describedby={describedBy(campo, error, ayuda)}
        className={cn(CLASES_CAMPO, className)}
        {...props}
      />
    </Field>
  );
}
