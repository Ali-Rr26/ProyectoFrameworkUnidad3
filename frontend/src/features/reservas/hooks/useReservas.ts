import { keepPreviousData, useQuery } from '@tanstack/react-query';
import { QUERY_KEYS } from '../../../constants/query-keys.constants';
import { consultarDisponibilidad } from '../../../services/catalogo.service';
import {
  listarMisReservas,
  listarReservas,
  mesasDisponiblesParaReserva,
  obtenerMiReserva,
} from '../../../services/reservas.service';

export function useDisponibilidad(slug: string, fecha: string, personas: number) {
  return useQuery({
    queryKey: QUERY_KEYS.disponibilidad(slug, fecha, personas),
    queryFn: () => consultarDisponibilidad(slug, fecha, personas),
    enabled: Boolean(fecha) && personas > 0,
  });
}

export function useMisReservas(pagina: number) {
  return useQuery({
    queryKey: [...QUERY_KEYS.misReservas, pagina],
    queryFn: () => listarMisReservas(pagina),
    placeholderData: keepPreviousData,
  });
}

export function useMiReserva(uuid: string) {
  return useQuery({ queryKey: QUERY_KEYS.miReserva(uuid), queryFn: () => obtenerMiReserva(uuid) });
}

/** Mesas libres en la franja de la reserva (las calcula el backend); solo al aprobar. */
export function useMesasDisponibles(uuid: string, habilitado: boolean) {
  return useQuery({
    queryKey: QUERY_KEYS.mesasDisponibles(uuid),
    queryFn: () => mesasDisponiblesParaReserva(uuid),
    enabled: habilitado,
    staleTime: 0,
  });
}

export function useReservas(filtros: { fecha?: string; estado?: string }) {
  return useQuery({
    queryKey: [...QUERY_KEYS.reservas, filtros],
    queryFn: () => listarReservas(filtros),
    refetchInterval: 30_000,
  });
}
