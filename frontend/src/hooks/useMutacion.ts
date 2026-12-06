import { useMutation, useQueryClient } from '@tanstack/react-query';
import type { QueryKey } from '@tanstack/react-query';
import { mensajeDeError } from '../utils/errores';
import { useToast } from './useToast';

interface Opciones<R> {
  /** Claves a invalidar tras el éxito. */
  invalidar: QueryKey[];
  exito?: string | ((resultado: R) => string);
  alTerminar?: (resultado: R) => void;
}

/** Mutación con invalidación y aviso (éxito o `message` del backend). */
export function useMutacion<V, R>(
  fn: (variables: V) => Promise<R>,
  { invalidar, exito, alTerminar }: Opciones<R>,
) {
  const queryClient = useQueryClient();
  const { mostrar } = useToast();

  return useMutation({
    mutationFn: fn,
    onSuccess: async (resultado) => {
      await Promise.all(invalidar.map((queryKey) => queryClient.invalidateQueries({ queryKey })));
      if (exito) mostrar(typeof exito === 'string' ? exito : exito(resultado), 'success');
      alTerminar?.(resultado);
    },
    onError: (error) => mostrar(mensajeDeError(error), 'danger'),
  });
}
