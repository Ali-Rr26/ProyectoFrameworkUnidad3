import { keepPreviousData, useQuery } from '@tanstack/react-query';
import { QUERY_KEYS } from '../../../constants/query-keys.constants';
import { listarUsuarios } from '../../../services/administracion.service';

export function useUsuarios(pagina: number) {
  return useQuery({
    queryKey: [...QUERY_KEYS.usuarios, pagina],
    queryFn: () => listarUsuarios(pagina),
    placeholderData: keepPreviousData,
  });
}

/** Repartidores activos de la empresa (para asignar pedidos a domicilio). */
export function useRepartidores() {
  return useQuery({
    queryKey: [...QUERY_KEYS.usuarios, 'repartidores'],
    queryFn: async () =>
      (await listarUsuarios(1, 100)).data.filter((u) => u.activo && u.rol?.slug === 'repartidor'),
  });
}
