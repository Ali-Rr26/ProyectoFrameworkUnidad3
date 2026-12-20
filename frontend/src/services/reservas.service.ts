import type { Mesa } from '../features/catalogo/types';
import type { Reserva } from '../features/reservas/types';
import { enviar, obtenerDatos, obtenerPagina } from './http';

export const crearReserva = (
  slug: string,
  datos: { inicio: string; personas: number; notas?: string },
) => enviar<Reserva>('post', `/cliente/empresas/${encodeURIComponent(slug)}/reservas`, datos);
export const listarMisReservas = (page: number) =>
  obtenerPagina<Reserva>('/cliente/reservas', { page });
export const obtenerMiReserva = (uuid: string) =>
  obtenerDatos<Reserva>(`/cliente/reservas/${uuid}`);
export const cancelarMiReserva = (uuid: string) =>
  enviar<Reserva>('post', `/cliente/reservas/${uuid}/cancelar`);

export type AccionReserva = 'checkin' | 'completar' | 'no-asistio' | 'cancelar' | 'rechazar';

export const listarReservas = (params: { fecha?: string; estado?: string; page?: number }) =>
  obtenerPagina<Reserva>('/app/reservas', { per_page: 50, ...params });
export const ejecutarAccionReserva = (uuid: string, accion: AccionReserva, motivo?: string) =>
  enviar<Reserva>('post', `/app/reservas/${uuid}/${accion}`, motivo ? { motivo } : undefined);
export const mesasDisponiblesParaReserva = (uuid: string) =>
  obtenerDatos<Mesa[]>(`/app/reservas/${uuid}/mesas-disponibles`);
export const aprobarReserva = (uuid: string, mesas: string[]) =>
  enviar<Reserva>('post', `/app/reservas/${uuid}/aprobar`, { mesas });
