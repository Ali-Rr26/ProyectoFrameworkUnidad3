import { keepPreviousData, useQuery } from '@tanstack/react-query';
import { QUERY_KEYS } from '../../../constants/query-keys.constants';
import { obtenerReporte } from '../../../services/administracion.service';
import type { Periodo } from '../../../services/administracion.service';
import {
  listarEmpresasPlataforma,
  listarUsuariosPlataforma,
} from '../../../services/plataforma.service';
import type { FiltrosUsuarios } from '../../../services/plataforma.service';
import type { MetricaEmpresa } from '../types';

export function useEmpresasPlataforma(pagina: number, porPagina = 20) {
  return useQuery({
    queryKey: [...QUERY_KEYS.plataforma, 'empresas', pagina, porPagina],
    queryFn: () => listarEmpresasPlataforma(pagina, porPagina),
    placeholderData: keepPreviousData,
  });
}

export function useMetricas(periodo: Periodo) {
  return useQuery({
    queryKey: [...QUERY_KEYS.plataforma, 'metricas', periodo],
    queryFn: () => obtenerReporte<MetricaEmpresa[]>('/plataforma/reportes/empresas', periodo),
  });
}

export function useUsuariosPlataforma(filtros: FiltrosUsuarios) {
  return useQuery({
    queryKey: [...QUERY_KEYS.plataformaUsuarios, filtros],
    queryFn: () => listarUsuariosPlataforma(filtros),
    placeholderData: keepPreviousData,
  });
}
