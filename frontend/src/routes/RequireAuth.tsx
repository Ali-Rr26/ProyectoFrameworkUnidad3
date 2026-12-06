import type { ReactNode } from 'react';
import { Navigate, useLocation } from 'react-router';
import { Spinner } from '../components/ui';
import { ROUTES } from '../constants/routes.constants';
import { useAuth } from '../hooks/useAuth';

/** Sin sesión → login, recordando a dónde quería ir. */
export function RequireAuth({ children }: { children: ReactNode }) {
  const { usuario, cargando } = useAuth();
  const ubicacion = useLocation();

  if (cargando) return <Spinner />;
  if (!usuario) return <Navigate to={ROUTES.login} replace state={{ desde: ubicacion.pathname }} />;
  return children;
}
