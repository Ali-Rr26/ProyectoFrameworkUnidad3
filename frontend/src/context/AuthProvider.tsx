import { useQuery, useQueryClient } from '@tanstack/react-query';
import { useCallback, useEffect, useMemo } from 'react';
import type { ReactNode } from 'react';
import { EVENTO_SESION_EXPIRADA } from '../constants/api.constants';
import type { Perfil } from '../features/auth/types';
import { QUERY_KEYS } from '../constants/query-keys.constants';
import { cerrarSesion, iniciarSesion, obtenerPerfil } from '../services/auth.service';
import type { Credenciales } from '../services/auth.service';
import { AuthContext } from './auth-context';

/** El perfil vive en TanStack Query (`/api/auth/me`); este contexto solo lo expone. */
export function AuthProvider({ children }: { children: ReactNode }) {
  const queryClient = useQueryClient();
  const { data, isPending } = useQuery({
    queryKey: QUERY_KEYS.me,
    queryFn: obtenerPerfil,
    staleTime: Infinity,
    retry: false,
  });

  useEffect(() => {
    const limpiar = () => {
      queryClient.setQueryData(QUERY_KEYS.me, null);
    };
    window.addEventListener(EVENTO_SESION_EXPIRADA, limpiar);
    return () => window.removeEventListener(EVENTO_SESION_EXPIRADA, limpiar);
  }, [queryClient]);

  /**
   * Cambia de usuario: borra los datos del anterior y fija el perfil nuevo.
   * No usar `queryClient.clear()`: elimina también la consulta `me` que observa este
   * proveedor y el perfil nuevo quedaría en una consulta sin observadores (la interfaz
   * seguiría sin sesión y RequireAuth devolvería al login).
   */
  const cambiarUsuario = useCallback(
    (perfil: Perfil | null) => {
      queryClient.removeQueries({ predicate: (q) => q.queryKey[0] !== QUERY_KEYS.me[0] });
      queryClient.setQueryData(QUERY_KEYS.me, perfil);
    },
    [queryClient],
  );

  const ingresar = useCallback(
    async (credenciales: Credenciales) => {
      const perfil = await iniciarSesion(credenciales);
      // El login no trae rol ni empresa cargados: se pide el perfil completo.
      const completo = (await obtenerPerfil()) ?? perfil;
      cambiarUsuario(completo);
      return completo;
    },
    [cambiarUsuario],
  );

  const salir = useCallback(async () => {
    try {
      await cerrarSesion();
    } finally {
      cambiarUsuario(null);
    }
  }, [cambiarUsuario]);

  const valor = useMemo(
    () => ({ usuario: data ?? null, cargando: isPending, ingresar, salir }),
    [data, isPending, ingresar, salir],
  );

  return <AuthContext value={valor}>{children}</AuthContext>;
}
