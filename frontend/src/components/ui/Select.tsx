import { useId } from 'react';
import type { ComponentProps } from 'react';
import { cn } from '../../utils/cn';
import { CLASES_CAMPO, describedBy } from './campo';
import { Field } from './Field';

export interface OpcionSelect {
  valor: string;
  etiqueta: string;
}

export interface SelectProps extends Omit<ComponentProps<'select'>, 'children'> {
  label: string;
  opciones: OpcionSelect[];
  placeholder?: string;
  error?: string;
  ayuda?: string;
}

export function Select({
  label,
  opciones,
  placeholder,
  error,
  ayuda,
  id,
  className,
  ...props
}: SelectProps) {
  const generado = useId();
  const campo = id ?? generado;

  return (
    <Field id={campo} label={label} error={error} ayuda={ayuda}>
      <select
        id={campo}
        aria-invalid={error ? true : undefined}
        aria-describedby={describedBy(campo, error, ayuda)}
        className={cn(CLASES_CAMPO, className)}
        {...props}
      >
        {placeholder && <option value="">{placeholder}</option>}
        {opciones.map((o) => (
          <option key={o.valor} value={o.valor}>
            {o.etiqueta}
          </option>
        ))}
      </select>
    </Field>
  );
}
