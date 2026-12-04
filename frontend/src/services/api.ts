import axios from 'axios';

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
