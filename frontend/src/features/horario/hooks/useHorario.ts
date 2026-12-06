import { useQuery } from '@tanstack/react-query';
import { QUERY_KEYS } from '../../../constants/query-keys.constants';
import {
  listarCierres,
  listarZonas,
  obtenerConfiguracion,
  obtenerHorario,
} from '../../../services/administracion.service';

export function useHorario() {
  return useQuery({ queryKey: QUERY_KEYS.horario, queryFn: obtenerHorario });
}

export function useCierres() {
  return useQuery({ queryKey: [...QUERY_KEYS.horario, 'cierres'], queryFn: listarCierres });
}

export function useConfiguracion() {
  return useQuery({ queryKey: QUERY_KEYS.configuracion, queryFn: obtenerConfiguracion });
}

export function useZonas() {
  return useQuery({ queryKey: [...QUERY_KEYS.configuracion, 'zonas'], queryFn: listarZonas });
}
