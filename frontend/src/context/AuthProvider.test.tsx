import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { render, screen, waitFor } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { useAuth } from '../hooks/useAuth';
import * as authService from '../services/auth.service';
import { perfil } from '../test/utils';
import { AuthProvider } from './AuthProvider';

function Estado() {
  const { usuario, ingresar, salir } = useAuth();
  return (
    <>
      <p>{usuario ? `Sesión de ${usuario.email}` : 'Sin sesión'}</p>
      <button onClick={() => void ingresar({ email: 'admin@ejemplo.test', password: 'x' })}>
        entrar
      </button>
      <button onClick={() => void salir()}>salir</button>
    </>
  );
}

describe('AuthProvider', () => {
  afterEach(() => vi.restoreAllMocks());

  // Regresión: con queryClient.clear() el perfil quedaba en una consulta sin observadores.
  it('tras ingresar la interfaz ve la sesión, y tras salir deja de verla', async () => {
    const admin = perfil('administrador', []);
    const me = vi
      .spyOn(authService, 'obtenerPerfil')
      .mockResolvedValueOnce(null)
      .mockResolvedValueOnce(admin);
    vi.spyOn(authService, 'iniciarSesion').mockResolvedValue(admin);
    vi.spyOn(authService, 'cerrarSesion').mockResolvedValue();

    render(
      <QueryClientProvider
        client={new QueryClient({ defaultOptions: { queries: { retry: false } } })}
      >
        <AuthProvider>
          <Estado />
        </AuthProvider>
      </QueryClientProvider>,
    );
    expect(await screen.findByText('Sin sesión')).toBeInTheDocument();

    await userEvent.click(screen.getByRole('button', { name: 'entrar' }));
    expect(await screen.findByText(`Sesión de ${admin.email}`)).toBeInTheDocument();
    expect(me).toHaveBeenCalledTimes(2);

    await userEvent.click(screen.getByRole('button', { name: 'salir' }));
    await waitFor(() => expect(screen.getByText('Sin sesión')).toBeInTheDocument());
  });
});
