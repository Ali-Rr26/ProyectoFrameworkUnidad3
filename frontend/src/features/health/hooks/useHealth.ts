import { useQuery } from '@tanstack/react-query';
import { QUERY_KEYS } from '../../../constants/query-keys.constants';
import { getHealth } from '../../../services/health.service';

/** Estado de la API y de la base de datos. */
export function useHealth() {
  return useQuery({
    queryKey: QUERY_KEYS.health,
    queryFn: getHealth,
    retry: false,
  });
}
