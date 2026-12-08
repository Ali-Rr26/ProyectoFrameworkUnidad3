import { lazy, Suspense } from 'react';
import type { ComponentType, ReactNode } from 'react';
import { createBrowserRouter } from 'react-router';
import type { RouteObject } from 'react-router';
import { PanelLayout } from '../components/layout/PanelLayout';
import { PublicLayout } from '../components/layout/PublicLayout';
import { Spinner } from '../components/ui';
import { MENU_PERSONAL } from '../constants/navigation.constants';
import { PERMISOS } from '../constants/permisos.constants';
import type { Permiso } from '../constants/permisos.constants';
import { ROUTES } from '../constants/routes.constants';
import { InicioPanel } from './InicioPanel';
import { RequireAuth } from './RequireAuth';
import { RequirePermission } from './RequirePermission';

type Cargador = () => Promise<{ default: ComponentType }>;

function perezosa(cargar: Cargador) {
  const Pagina = lazy(cargar);
  return (
    <Suspense fallback={<Spinner />}>
      <Pagina />
    </Suspense>
  );
}

function protegida(cargar: Cargador, permisos: Permiso | Permiso[]): ReactNode {
  return (
    <RequireAuth>
      <RequirePermission permisos={permisos}>{perezosa(cargar)}</RequirePermission>
    </RequireAuth>
  );
}

/** Los permisos de cada pantalla del panel son los mismos del menú (una sola fuente). */
const permisosDe = (ruta: string): Permiso[] =>
  MENU_PERSONAL.find((i) => i.to === ruta)?.permisos ?? [];

const PANEL: Record<string, Cargador> = {
  [ROUTES.app.pedidos]: () => import('../pages/app/PedidosPage'),
  [ROUTES.app.pagos]: () => import('../pages/app/PagosPage'),
  [ROUTES.app.reservas]: () => import('../pages/app/ReservasPage'),
  [ROUTES.app.excepciones]: () => import('../pages/app/ExcepcionesPage'),
  [ROUTES.app.disponibilidad]: () => import('../pages/app/DisponibilidadPage'),
  [ROUTES.app.hoy]: () => import('../pages/app/HoyPage'),
  [ROUTES.app.catalogo]: () => import('../pages/app/CatalogoPage'),
  [ROUTES.app.mesas]: () => import('../pages/app/MesasPage'),
  [ROUTES.app.usuarios]: () => import('../pages/app/UsuariosPage'),
  [ROUTES.app.horario]: () => import('../pages/app/HorarioPage'),
  [ROUTES.app.configuracion]: () => import('../pages/app/ConfiguracionPage'),
  [ROUTES.app.reportes]: () => import('../pages/app/ReportesPage'),
  [ROUTES.app.auditoria]: () => import('../pages/app/AuditoriaPage'),
  [ROUTES.plataforma.empresas]: () => import('../pages/plataforma/EmpresasPage'),
  [ROUTES.plataforma.usuarios]: () => import('../pages/plataforma/UsuariosPlataformaPage'),
  [ROUTES.plataforma.metricas]: () => import('../pages/plataforma/MetricasPage'),
  [ROUTES.plataforma.auditoria]: () => import('../pages/plataforma/AuditoriaGlobalPage'),
};

export const rutas: RouteObject[] = [
  {
    element: <PublicLayout />,
    children: [
      { path: ROUTES.inicio, element: perezosa(() => import('../pages/InicioPage')) },
      { path: ROUTES.cafeteriaPatron, element: perezosa(() => import('../pages/CafeteriaPage')) },
      {
        path: ROUTES.reservarPatron,
        element: protegida(() => import('../pages/ReservarPage'), PERMISOS.reservasCrear),
      },
      { path: ROUTES.login, element: perezosa(() => import('../pages/LoginPage')) },
      { path: ROUTES.registro, element: perezosa(() => import('../pages/RegistroPage')) },
      { path: ROUTES.carrito, element: perezosa(() => import('../pages/CarritoPage')) },
      {
        path: ROUTES.misPedidos,
        element: protegida(() => import('../pages/MisPedidosPage'), PERMISOS.pedidosVerPropios),
      },
      {
        path: ROUTES.miPedidoPatron,
        element: protegida(() => import('../pages/MiPedidoPage'), PERMISOS.pedidosVerPropios),
      },
      {
        path: ROUTES.misReservas,
        element: protegida(() => import('../pages/MisReservasPage'), PERMISOS.reservasVerPropias),
      },
      {
        path: ROUTES.miReservaPatron,
        element: protegida(() => import('../pages/MiReservaPage'), PERMISOS.reservasVerPropias),
      },
      { path: ROUTES.estado, element: perezosa(() => import('../pages/EstadoPage')) },
      { path: '*', element: perezosa(() => import('../pages/NoEncontradaPage')) },
    ],
  },
  {
    element: (
      <RequireAuth>
        <PanelLayout />
      </RequireAuth>
    ),
    children: [
      { path: '/app', element: <InicioPanel /> },
      { path: '/plataforma', element: <InicioPanel /> },
      ...Object.entries(PANEL).map(([path, cargar]) => ({
        path,
        element: protegida(cargar, permisosDe(path)),
      })),
      {
        path: ROUTES.app.pedidoPatron,
        element: protegida(() => import('../pages/app/PedidoPage'), permisosDe(ROUTES.app.pedidos)),
      },
    ],
  },
];

export const router = createBrowserRouter(rutas);
