import { zodResolver } from '@hookform/resolvers/zod';
import { useState } from 'react';
import { useForm } from 'react-hook-form';
import type { DefaultValues, FieldValues } from 'react-hook-form';
import type { z } from 'zod';
import { aplicarErrores } from '../utils/formularios';

/**
 * Estado común de los formularios crear/editar en modal: abre con valores, valida con
 * Zod y asigna los errores 422 del backend a los campos.
 */
export function useFormularioModal<T extends FieldValues, E>(
  esquema: z.ZodType<T, T>,
  vacio: DefaultValues<T>,
) {
  const [editando, setEditando] = useState<E | null | undefined>(undefined);
  const [errorGeneral, setErrorGeneral] = useState<string | null>(null);
  const form = useForm<T>({
    resolver: zodResolver(esquema),
    mode: 'onChange',
    defaultValues: vacio,
  });

  const abrir = (entidad: E | null, valores: DefaultValues<T> = vacio) => {
    setErrorGeneral(null);
    form.reset(valores);
    setEditando(entidad);
  };

  return {
    form,
    abierto: editando !== undefined,
    editando: editando ?? null,
    errorGeneral,
    abrir,
    cerrar: () => setEditando(undefined),
    fallo: (error: unknown) => setErrorGeneral(aplicarErrores(error, form.setError)),
  };
}
