import type { Usuario } from '../features/personal/types';
import type { DiaHorario } from '../features/horario/types';
import type { RegistroAuditoria } from '../features/reportes/types';
import { enviar, obtenerDatos, obtenerPagina } from './http';

export const listarUsuarios = (page: number, per_page = 20) =>
  obtenerPagina<Usuario>('/app/usuarios', { page, per_page });
export const crearUsuario = (datos: Record<string, unknown>) =>
  enviar<Usuario>('post', '/app/usuarios', datos);
export const cambiarEstadoUsuario = (uuid: string, activar: boolean) =>
  enviar<Usuario>('post', `/app/usuarios/${uuid}/${activar ? 'activar' : 'desactivar'}`);

export const obtenerHorario = () => obtenerDatos<DiaHorario[]>('/app/horario');
export const guardarHorario = (dias: DiaHorario[]) =>
  enviar<DiaHorario[]>('put', '/app/horario', { dias });

export type Periodo = { desde?: string; hasta?: string };
export const obtenerReporte = <T>(url: string, periodo: Periodo) => obtenerDatos<T>(url, periodo);
export const listarAuditoria = (
  url: string,
  params: Periodo & { accion?: string; page?: number },
) => obtenerPagina<RegistroAuditoria>(url, params);
