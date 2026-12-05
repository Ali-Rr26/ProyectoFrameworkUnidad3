import axios from 'axios';
import type { Perfil } from '../features/auth/types';
import { api, obtenerCsrf } from './api';

export interface Credenciales {
  email: string;
  password: string;
  recordar?: boolean;
}

export interface DatosRegistro {
  nombre: string;
  email: string;
  telefono?: string;
  password: string;
  password_confirmation: string;
}

/** Sesión actual o `null` si no hay (401). */
export async function obtenerPerfil(): Promise<Perfil | null> {
  try {
    const { data } = await api.get<{ data: Perfil }>('/auth/me');
    return data.data;
  } catch (error) {
    if (axios.isAxiosError(error) && error.response?.status === 401) return null;
    throw error;
  }
}

export async function iniciarSesion(credenciales: Credenciales): Promise<Perfil> {
  await obtenerCsrf();
  const { data } = await api.post<{ data: Perfil }>('/auth/login', credenciales);
  return data.data;
}

export async function registrarse(datos: DatosRegistro): Promise<void> {
  await obtenerCsrf();
  await api.post('/auth/register', datos);
}

export async function cerrarSesion(): Promise<void> {
  await api.post('/auth/logout');
}
