import { useQuery } from '@tanstack/react-query';
import { QUERY_KEYS } from '../../../constants/query-keys.constants';
import { obtenerEmpresa } from '../../../services/empresas.service';

/** Detalle con horario; se refresca cada minuto para que «Abierto/Cerrado» no quede viejo. */
export function useEmpresa(slug: string) {
  return useQuery({
    queryKey: QUERY_KEYS.empresa(slug),
    queryFn: () => obtenerEmpresa(slug),
    refetchInterval: 60_000,
  });
}
