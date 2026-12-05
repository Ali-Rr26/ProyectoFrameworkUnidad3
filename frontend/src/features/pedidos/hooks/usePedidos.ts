import { keepPreviousData, useQuery } from '@tanstack/react-query';
import { QUERY_KEYS } from '../../../constants/query-keys.constants';
import {
  listarMisPedidos,
  listarPagos,
  listarPedidos,
  obtenerMiPedido,
  obtenerPedido,
} from '../../../services/pedidos.service';

export function useMisPedidos(pagina: number) {
  return useQuery({
    queryKey: [...QUERY_KEYS.misPedidos, pagina],
    queryFn: () => listarMisPedidos(pagina),
    placeholderData: keepPreviousData,
  });
}

/** Se refresca cada 20 s: el cliente ve avanzar su pedido sin recargar. */
export function useMiPedido(uuid: string) {
  return useQuery({
    queryKey: QUERY_KEYS.miPedido(uuid),
    queryFn: () => obtenerMiPedido(uuid),
    refetchInterval: 20_000,
  });
}

export function usePedidos(filtros: {
  estado?: string;
  tipo_entrega?: string;
  codigo?: string;
  page?: number;
  per_page?: number;
}) {
  return useQuery({
    queryKey: [...QUERY_KEYS.pedidos, filtros],
    queryFn: () => listarPedidos(filtros),
    refetchInterval: 20_000,
    placeholderData: keepPreviousData,
  });
}

export function usePedido(uuid: string) {
  return useQuery({ queryKey: QUERY_KEYS.pedido(uuid), queryFn: () => obtenerPedido(uuid) });
}

export function usePagos(estado: string, pagina: number) {
  return useQuery({
    queryKey: [...QUERY_KEYS.pagos, estado, pagina],
    queryFn: () => listarPagos(estado, pagina),
    placeholderData: keepPreviousData,
  });
}
