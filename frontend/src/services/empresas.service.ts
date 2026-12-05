import type { EmpresaDetalle, EmpresaPublica } from '../features/empresas/types';
import { api } from './api';

export async function listarEmpresas(): Promise<EmpresaPublica[]> {
  const { data } = await api.get<{ data: EmpresaPublica[] }>('/public/empresas');
  return data.data;
}

export async function obtenerEmpresa(slug: string): Promise<EmpresaDetalle> {
  const { data } = await api.get<{ data: EmpresaDetalle }>(
    `/public/empresas/${encodeURIComponent(slug)}`,
  );
  return data.data;
}
