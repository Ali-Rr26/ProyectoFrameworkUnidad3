import type { UseQueryResult } from '@tanstack/react-query';
import type { ReactNode } from 'react';
import { MESSAGES } from '../../constants/messages.constants';
import { mensajeDeError } from '../../utils/errores';
import { EmptyState } from './EmptyState';
import { ErrorState } from './ErrorState';
import { Spinner } from './Spinner';

interface QueryStateProps<T> {
  consulta: UseQueryResult<T>;
  vacio?: (datos: T) => boolean;
  textoVacio?: string;
  children: (datos: T) => ReactNode;
}

/** Cargando / error con reintentar / vacío / contenido (reglas/07 «Estados de una vista»). */
export function QueryState<T>({
  consulta,
  vacio,
  textoVacio = MESSAGES.sinResultados,
  children,
}: QueryStateProps<T>) {
  if (consulta.isPending) return <Spinner />;
  if (consulta.isError) {
    return (
      <ErrorState
        mensaje={mensajeDeError(consulta.error)}
        onReintentar={() => void consulta.refetch()}
        reintentando={consulta.isFetching}
      />
    );
  }
  if (vacio?.(consulta.data)) return <EmptyState titulo={textoVacio} />;
  return children(consulta.data);
}
