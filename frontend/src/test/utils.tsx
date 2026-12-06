import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { render } from '@testing-library/react';
import type { ReactNode } from 'react';
import { MemoryRouter } from 'react-router';
import { vi } from 'vitest';
import type { Permiso } from '../constants/permisos.constants';
import { AuthContext } from '../context/auth-context';
import type { AuthContextValue } from '../context/auth-context';
import { CarritoProvider } from '../context/CarritoProvider';
import { ThemeProvider } from '../context/ThemeProvider';
import { ToastProvider } from '../context/ToastProvider';
import type { Perfil } from '../features/auth/types';

/** Perfil de prueba con datos ficticios. */
export function perfil(rol: string, permisos: Permiso[], conEmpresa = true): Perfil {
  return {
    uuid: `u-${rol}`,
    nombre: `Usuario ${rol}`,
    email: `${rol}@ejemplo.test`,
    telefono: null,
    activo: true,
    rol: { slug: rol, nombre: rol },
    empresa: conEmpresa ? { uuid: 'e-1', nombre: 'Café Demo', slug: 'cafe-demo' } : null,
    permisos,
  };
}

export function renderConApp(
  ui: ReactNode,
  {
    usuario = null,
    ruta = '/',
    auth = {},
  }: { usuario?: Perfil | null; ruta?: string; auth?: Partial<AuthContextValue> } = {},
) {
  vi.stubGlobal('matchMedia', () => ({
    matches: false,
    addEventListener: vi.fn(),
    removeEventListener: vi.fn(),
  }));
  const client = new QueryClient({ defaultOptions: { queries: { retry: false } } });
  const valor: AuthContextValue = {
    usuario,
    cargando: false,
    ingresar: vi.fn(),
    salir: vi.fn(),
    ...auth,
  };

  return render(
    <QueryClientProvider client={client}>
      <ThemeProvider>
        <ToastProvider>
          <AuthContext value={valor}>
            <CarritoProvider>
              <MemoryRouter initialEntries={[ruta]}>{ui}</MemoryRouter>
            </CarritoProvider>
          </AuthContext>
        </ToastProvider>
      </ThemeProvider>
    </QueryClientProvider>,
  );
}
