import axios from 'axios';
import type { InternalAxiosRequestConfig } from 'axios';
import { EVENTO_SESION_EXPIRADA } from '../constants/api.constants';

/**
 * Cliente HTTP único para hablar con Laravel.
 * - baseURL relativa: en desarrollo Vite hace de proxy (mismo origen).
 * - withCredentials + withXSRFToken: requeridos por Sanctum en modo SPA.
 */
export const api = axios.create({
  baseURL: `${import.meta.env.VITE_API_URL ?? ''}/api`,
  withCredentials: true,
  withXSRFToken: true,
  headers: {
    Accept: 'application/json',
    'X-Requested-With': 'XMLHttpRequest',
  },
  timeout: 15_000,
});

/** Cookie XSRF-TOKEN de Sanctum; se pide antes del login y al recibir 419. */
export function obtenerCsrf(): Promise<unknown> {
  return axios.get(`${import.meta.env.VITE_API_URL ?? ''}/sanctum/csrf-cookie`, {
    withCredentials: true,
  });
}

type ConfigReintento = InternalAxiosRequestConfig & { _reintentoCsrf?: boolean };

api.interceptors.response.use(undefined, async (error: unknown) => {
  if (!axios.isAxiosError(error) || !error.response) throw error;
  const config = error.config as ConfigReintento | undefined;

  // 419: token CSRF vencido → se renueva y se reintenta una sola vez.
  if (error.response.status === 419 && config && !config._reintentoCsrf) {
    config._reintentoCsrf = true;
    await obtenerCsrf();
    return api.request(config);
  }

  // 401: la sesión terminó; AuthProvider (Fase 7) escucha el evento y limpia el estado.
  if (error.response.status === 401) {
    window.dispatchEvent(new Event(EVENTO_SESION_EXPIRADA));
  }

  throw error;
});
