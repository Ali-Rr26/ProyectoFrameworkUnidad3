import { keepPreviousData, useQuery } from '@tanstack/react-query';
import { QUERY_KEYS } from '../../../constants/query-keys.constants';
import {
  listarCategorias,
  listarCategoriasPublicas,
  listarDirecciones,
  listarMesas,
  listarProductos,
  listarProductosPublicos,
  obtenerOpcionesEntrega,
} from '../../../services/catalogo.service';

export function useCategoriasPublicas(slug: string) {
  return useQuery({
    queryKey: QUERY_KEYS.categorias(slug),
    queryFn: () => listarCategoriasPublicas(slug),
  });
}

export function useProductosPublicos(
  slug: string,
  filtros: { categoria?: string; buscar?: string; page: number },
) {
  return useQuery({
    queryKey: QUERY_KEYS.productos(slug, filtros),
    queryFn: () => listarProductosPublicos(slug, filtros),
    placeholderData: keepPreviousData,
  });
}

export function useOpcionesEntrega(slug: string | undefined) {
  return useQuery({
    queryKey: QUERY_KEYS.entrega(slug ?? ''),
    queryFn: () => obtenerOpcionesEntrega(slug ?? ''),
    enabled: Boolean(slug),
  });
}

export function useDirecciones(habilitado: boolean) {
  return useQuery({
    queryKey: QUERY_KEYS.direcciones,
    queryFn: listarDirecciones,
    enabled: habilitado,
  });
}

export function useCategorias() {
  return useQuery({ queryKey: [...QUERY_KEYS.catalogo, 'categorias'], queryFn: listarCategorias });
}

export function useProductos(filtros: { page: number; buscar?: string }) {
  return useQuery({
    queryKey: [...QUERY_KEYS.catalogo, 'productos', filtros],
    queryFn: () => listarProductos(filtros),
    placeholderData: keepPreviousData,
  });
}

export function useMesas(habilitado = true) {
  return useQuery({ queryKey: QUERY_KEYS.mesas, queryFn: listarMesas, enabled: habilitado });
}
