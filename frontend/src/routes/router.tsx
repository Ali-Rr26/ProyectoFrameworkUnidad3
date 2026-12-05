import { lazy, Suspense } from 'react';
import type { ComponentType } from 'react';
import { createBrowserRouter } from 'react-router';
import { PublicLayout } from '../components/layout/PublicLayout';
import { Spinner } from '../components/ui';
import { ROUTES } from '../constants/routes.constants';

function perezosa(cargar: () => Promise<{ default: ComponentType }>) {
  const Pagina = lazy(cargar);
  return (
    <Suspense fallback={<Spinner />}>
      <Pagina />
    </Suspense>
  );
}

export const router = createBrowserRouter([
  {
    element: <PublicLayout />,
    children: [
      { path: ROUTES.inicio, element: perezosa(() => import('../pages/InicioPage')) },
      { path: ROUTES.cafeteriaPatron, element: perezosa(() => import('../pages/CafeteriaPage')) },
      { path: ROUTES.estado, element: perezosa(() => import('../pages/EstadoPage')) },
      { path: '*', element: perezosa(() => import('../pages/NoEncontradaPage')) },
    ],
  },
]);
