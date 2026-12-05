import { useQuery } from '@tanstack/react-query';
import { QUERY_KEYS } from '../../../constants/query-keys.constants';
import { listarEmpresas } from '../../../services/empresas.service';

export function useEmpresas() {
  return useQuery({ queryKey: QUERY_KEYS.empresas, queryFn: listarEmpresas });
}
