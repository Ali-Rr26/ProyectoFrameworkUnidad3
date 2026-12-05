import axios from 'axios';
import { MESSAGES } from '../constants/messages.constants';

/** Contrato de error de la API: `{message, code, errors?}` (reglas/04). */
export interface ErrorApi {
  message: string;
  code: string;
  errors?: Record<string, string[]>;
}

function cuerpoDeError(error: unknown): Partial<ErrorApi> | null {
  if (!axios.isAxiosError(error)) return null;
  const datos: unknown = error.response?.data;
  return typeof datos === 'object' && datos !== null ? (datos as Partial<ErrorApi>) : null;
}

/** Mensaje para el usuario: el `message` del backend o un respaldo; nunca el texto técnico de Axios. */
export function mensajeDeError(error: unknown, respaldo: string = MESSAGES.errorGenerico): string {
  if (axios.isAxiosError(error) && !error.response) return MESSAGES.apiUnavailableTitle;
  const mensaje = cuerpoDeError(error)?.message;
  return typeof mensaje === 'string' && mensaje !== '' ? mensaje : respaldo;
}

export function codigoDeError(error: unknown): string | null {
  return cuerpoDeError(error)?.code ?? null;
}

/** Errores 422 por campo (primer mensaje de cada uno), para `setError` de React Hook Form. */
export function erroresDeCampo(error: unknown): Record<string, string> {
  const errores = cuerpoDeError(error)?.errors ?? {};
  return Object.fromEntries(
    Object.entries(errores).map(([campo, mensajes]) => [campo, mensajes[0] ?? '']),
  );
}
