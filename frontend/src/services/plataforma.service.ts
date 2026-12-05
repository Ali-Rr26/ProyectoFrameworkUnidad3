import type { Empresa } from '../features/plataforma/types';
import { enviar, obtenerPagina } from './http';

export const listarEmpresasPlataforma = (page: number) =>
  obtenerPagina<Empresa>('/plataforma/empresas', { page });
export const crearEmpresa = (datos: Record<string, unknown>) =>
  enviar<Empresa>('post', '/plataforma/empresas', datos);
export const cambiarEstadoEmpresa = (uuid: string, activar: boolean) =>
  enviar<Empresa>('post', `/plataforma/empresas/${uuid}/${activar ? 'reactivar' : 'suspender'}`);
