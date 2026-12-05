import { keepPreviousData, useQuery } from '@tanstack/react-query';
import { QUERY_KEYS } from '../../../constants/query-keys.constants';
import { obtenerReporte } from '../../../services/administracion.service';
import type { Periodo } from '../../../services/administracion.service';
import { listarEmpresasPlataforma } from '../../../services/plataforma.service';
import type { MetricaEmpresa } from '../types';

export function useEmpresasPlataforma(pagina: number) {
  return useQuery({
    queryKey: [...QUERY_KEYS.plataforma, 'empresas', pagina],
    queryFn: () => listarEmpresasPlataforma(pagina),
    placeholderData: keepPreviousData,
  });
}

export function useMetricas(periodo: Periodo) {
  return useQuery({
    queryKey: [...QUERY_KEYS.plataforma, 'metricas', periodo],
    queryFn: () => obtenerReporte<MetricaEmpresa[]>('/plataforma/reportes/empresas', periodo),
  });
}
