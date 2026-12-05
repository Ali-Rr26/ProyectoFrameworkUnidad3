import { useQuery } from '@tanstack/react-query';
import { QUERY_KEYS } from '../../../constants/query-keys.constants';
import { obtenerHorario } from '../../../services/administracion.service';

export function useHorario() {
  return useQuery({ queryKey: QUERY_KEYS.horario, queryFn: obtenerHorario });
}
