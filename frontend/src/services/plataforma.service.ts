import type { Usuario } from '../features/personal/types';
import type { Empresa } from '../features/plataforma/types';
import { enviar, obtenerPagina } from './http';

export const listarEmpresasPlataforma = (page: number, per_page = 20) =>
  obtenerPagina<Empresa>('/plataforma/empresas', { page, per_page });
export const crearEmpresa = (datos: Record<string, unknown>) =>
  enviar<Empresa>('post', '/plataforma/empresas', datos);
export const cambiarEstadoEmpresa = (uuid: string, activar: boolean) =>
  enviar<Empresa>('post', `/plataforma/empresas/${uuid}/${activar ? 'reactivar' : 'suspender'}`);

export interface FiltrosUsuarios {
  page: number;
  empresa?: string;
}
export const listarUsuariosPlataforma = (filtros: FiltrosUsuarios) =>
  obtenerPagina<Usuario>('/plataforma/usuarios', filtros);
export const crearUsuarioPlataforma = (datos: Record<string, unknown>) =>
  enviar<Usuario>('post', '/plataforma/usuarios', datos);
export const cambiarEstadoUsuarioPlataforma = (uuid: string, activar: boolean) =>
  enviar<Usuario>('post', `/plataforma/usuarios/${uuid}/${activar ? 'activar' : 'desactivar'}`);
