import type { Paginado } from '../types/api';
import { api } from './api';

export async function obtenerDatos<T>(url: string, params?: object): Promise<T> {
  const { data } = await api.get<{ data: T }>(url, { params });
  return data.data;
}

export async function obtenerPagina<T>(url: string, params?: object): Promise<Paginado<T>> {
  const { data } = await api.get<Paginado<T>>(url, { params });
  return data;
}

export async function enviar<T>(
  metodo: 'post' | 'put' | 'patch' | 'delete',
  url: string,
  cuerpo?: unknown,
  cabeceras?: Record<string, string>,
): Promise<T> {
  const { data } = await api.request<{ data: T }>({
    method: metodo,
    url,
    data: cuerpo,
    headers: cabeceras,
  });
  return data?.data;
}

/** Crear pedidos y pagar con tarjeta exige `Idempotency-Key` (reintentos seguros). */
export function idempotencia(clave: string = crypto.randomUUID()): Record<string, string> {
  return { 'Idempotency-Key': clave };
}
