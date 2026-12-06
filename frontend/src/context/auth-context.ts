import { createContext } from 'react';
import type { Perfil } from '../features/auth/types';
import type { Credenciales } from '../services/auth.service';

export interface AuthContextValue {
  usuario: Perfil | null;
  cargando: boolean;
  ingresar: (credenciales: Credenciales) => Promise<Perfil>;
  salir: () => Promise<void>;
}

export const AuthContext = createContext<AuthContextValue | null>(null);
