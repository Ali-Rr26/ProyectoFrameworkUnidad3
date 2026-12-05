import { AxiosError, AxiosHeaders } from 'axios';
import { describe, expect, it } from 'vitest';
import { MESSAGES } from '../constants/messages.constants';
import { codigoDeError, erroresDeCampo, mensajeDeError } from './errores';

function errorHttp(status: number, data: unknown): AxiosError {
  const config = { headers: new AxiosHeaders() };
  return new AxiosError('Request failed', 'ERR_BAD_REQUEST', config, null, {
    status,
    statusText: '',
    headers: {},
    config,
    data,
  });
}

describe('errores', () => {
  it('usa el message del contrato y los errores por campo', () => {
    const error = errorHttp(422, {
      message: 'Datos inválidos.',
      code: 'VALIDACION',
      errors: { email: ['Correo requerido.'] },
    });

    expect(mensajeDeError(error)).toBe('Datos inválidos.');
    expect(codigoDeError(error)).toBe('VALIDACION');
    expect(erroresDeCampo(error)).toEqual({ email: 'Correo requerido.' });
  });

  it('nunca muestra el texto técnico de Axios', () => {
    expect(mensajeDeError(errorHttp(500, '<html>'))).toBe(MESSAGES.errorGenerico);
    expect(mensajeDeError(new AxiosError('Network Error'))).toBe(MESSAGES.apiUnavailableTitle);
  });
});
