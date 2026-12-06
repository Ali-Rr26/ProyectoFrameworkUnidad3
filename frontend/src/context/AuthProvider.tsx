import { useQuery, useQueryClient } from '@tanstack/react-query';
import { useCallback, useEffect, useMemo } from 'react';
import type { ReactNode } from 'react';
import { EVENTO_SESION_EXPIRADA } from '../constants/api.constants';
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

  const ingresar = useCallback(
    async (credenciales: Credenciales) => {
      const perfil = await iniciarSesion(credenciales);
      queryClient.clear();
      // El login no trae rol ni empresa cargados: se pide el perfil completo.
      const completo = (await obtenerPerfil()) ?? perfil;
      queryClient.setQueryData(QUERY_KEYS.me, completo);
      return completo;
    },
    [queryClient],
  );

  const salir = useCallback(async () => {
    try {
      await cerrarSesion();
    } finally {
      queryClient.clear();
      queryClient.setQueryData(QUERY_KEYS.me, null);
    }
  }, [queryClient]);

  const valor = useMemo(
    () => ({ usuario: data ?? null, cargando: isPending, ingresar, salir }),
    [data, isPending, ingresar, salir],
  );

  return <AuthContext value={valor}>{children}</AuthContext>;
}
