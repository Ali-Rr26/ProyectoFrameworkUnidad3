import { useId } from 'react';
import type { ComponentProps } from 'react';
import { cn } from '../../utils/cn';
import { CLASES_CAMPO, describedBy } from './campo';
import { Field } from './Field';

export interface TextareaProps extends ComponentProps<'textarea'> {
  label: string;
  error?: string;
  ayuda?: string;
}

export function Textarea({ label, error, ayuda, id, className, ...props }: TextareaProps) {
  const generado = useId();
  const campo = id ?? generado;

  return (
    <Field id={campo} label={label} error={error} ayuda={ayuda}>
      <textarea
        id={campo}
        rows={3}
        aria-invalid={error ? true : undefined}
        aria-describedby={describedBy(campo, error, ayuda)}
        className={cn(CLASES_CAMPO, 'py-2', className)}
        {...props}
      />
    </Field>
  );
}
