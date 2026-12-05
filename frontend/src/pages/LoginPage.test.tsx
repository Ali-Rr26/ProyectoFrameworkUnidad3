import { screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { AxiosError, AxiosHeaders } from 'axios';
import { describe, expect, it, vi } from 'vitest';
import { renderConApp } from '../test/utils';
import LoginPage from './LoginPage';

function error422() {
  const config = { headers: new AxiosHeaders() };
  return new AxiosError('Request failed', 'ERR_BAD_REQUEST', config, null, {
    status: 422,
    statusText: '',
    headers: {},
    config,
    data: {
      message: 'Las credenciales no son correctas.',
      code: 'VALIDACION',
      errors: { email: ['Las credenciales no son correctas.'] },
    },
  });
}

describe('LoginPage', () => {
  it('deshabilita el envío hasta que el formulario es válido', async () => {
    renderConApp(<LoginPage />);
    const boton = screen.getByRole('button', { name: 'Ingresar' });
    expect(boton).toBeDisabled();

    await userEvent.type(screen.getByLabelText('Correo'), 'cliente@ejemplo.test');
    await userEvent.type(screen.getByLabelText('Contraseña'), 'secreta123');
    expect(boton).toBeEnabled();
  });

  it('muestra los errores 422 de Laravel en el campo y arriba del formulario', async () => {
    const ingresar = vi.fn().mockRejectedValue(error422());
    renderConApp(<LoginPage />, { auth: { ingresar } });

    await userEvent.type(screen.getByLabelText('Correo'), 'cliente@ejemplo.test');
    await userEvent.type(screen.getByLabelText('Contraseña'), 'incorrecta');
    await userEvent.click(screen.getByRole('button', { name: 'Ingresar' }));

    expect(ingresar).toHaveBeenCalledWith({
      email: 'cliente@ejemplo.test',
      password: 'incorrecta',
      recordar: false,
    });
    expect(await screen.findAllByText('Las credenciales no son correctas.')).toHaveLength(2);
  });
});
