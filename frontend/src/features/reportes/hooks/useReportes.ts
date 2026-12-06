import { keepPreviousData, useQuery } from '@tanstack/react-query';
import { QUERY_KEYS } from '../../../constants/query-keys.constants';
import { listarAuditoria, obtenerReporte } from '../../../services/administracion.service';
import type { Periodo } from '../../../services/administracion.service';

export function useReporte<T>(url: string, periodo: Periodo, refrescar?: number) {
  return useQuery({
    queryKey: [...QUERY_KEYS.reportes, url, periodo],
    queryFn: () => obtenerReporte<T>(url, periodo),
    refetchInterval: refrescar,
  });
}

export function useAuditoria(url: string, filtros: Periodo & { accion?: string; page: number }) {
  return useQuery({
    queryKey: [...QUERY_KEYS.auditoria, url, filtros],
    queryFn: () => listarAuditoria(url, filtros),
    placeholderData: keepPreviousData,
  });
}
