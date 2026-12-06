import type { Usuario } from '../features/personal/types';
import type { ZonaEnvio } from '../features/catalogo/types';
import type { CierreEspecial, Configuracion, DiaHorario } from '../features/horario/types';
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

export const obtenerConfiguracion = () => obtenerDatos<Configuracion>('/app/configuracion');
export const guardarConfiguracion = (datos: Partial<Configuracion>) =>
  enviar<Configuracion>('patch', '/app/configuracion', datos);

export const listarZonas = () => obtenerDatos<ZonaEnvio[]>('/app/zonas-envio');
export const guardarZona = (datos: Omit<ZonaEnvio, 'uuid'>, uuid?: string) =>
  enviar<ZonaEnvio>(
    uuid ? 'put' : 'post',
    uuid ? `/app/zonas-envio/${uuid}` : '/app/zonas-envio',
    datos,
  );

export const listarCierres = () =>
  obtenerPagina<CierreEspecial>('/app/cierres-especiales', { per_page: 100 });
export const crearCierre = (datos: Omit<CierreEspecial, 'uuid'>) =>
  enviar<CierreEspecial>('post', '/app/cierres-especiales', datos);
export const eliminarCierre = (uuid: string) =>
  enviar<null>('delete', `/app/cierres-especiales/${uuid}`);
