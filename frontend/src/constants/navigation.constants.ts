import { PERMISOS } from './permisos.constants';
import type { Permiso } from './permisos.constants';
import { ROUTES } from './routes.constants';

/**
 * Menú del personal. Un ítem se muestra si el usuario tiene **alguno** de sus permisos
 * (GET /api/auth/me) y pertenece al ámbito: `empresa` (personal con empresa) o
 * `plataforma` (Superadmin). La seguridad real está en el backend.
 */
export interface ItemMenu {
  to: string;
  etiqueta: string;
  permisos: Permiso[];
  /** Solo menú del personal; el del cliente no depende de empresa. */
  ambito?: 'empresa' | 'plataforma';
}

export const MENU_PERSONAL: ItemMenu[] = [
  {
    to: ROUTES.app.pedidos,
    etiqueta: 'Pedidos',
    permisos: [PERMISOS.pedidosVerTodos, PERMISOS.pedidosRepartir],
    ambito: 'empresa',
  },
  {
    to: ROUTES.app.pagos,
    etiqueta: 'Pagos',
    permisos: [PERMISOS.pagosVerificar],
    ambito: 'empresa',
  },
  {
    to: ROUTES.app.reservas,
    etiqueta: 'Reservas',
    permisos: [PERMISOS.reservasVerTodas],
    ambito: 'empresa',
  },
  {
    to: ROUTES.app.excepciones,
    etiqueta: 'Excepciones',
    permisos: [PERMISOS.reservasAprobar, PERMISOS.pagosReembolsar],
    ambito: 'empresa',
  },
  {
    to: ROUTES.app.disponibilidad,
    etiqueta: 'Disponibilidad',
    permisos: [PERMISOS.disponibilidadGestionar],
    ambito: 'empresa',
  },
  {
    to: ROUTES.app.hoy,
    etiqueta: 'Resumen del día',
    permisos: [PERMISOS.reportesOperativos],
    ambito: 'empresa',
  },
  {
    to: ROUTES.app.catalogo,
    etiqueta: 'Catálogo',
    permisos: [PERMISOS.catalogoGestionar],
    ambito: 'empresa',
  },
  {
    to: ROUTES.app.mesas,
    etiqueta: 'Mesas',
    permisos: [PERMISOS.catalogoGestionar],
    ambito: 'empresa',
  },
  {
    to: ROUTES.app.usuarios,
    etiqueta: 'Personal',
    permisos: [PERMISOS.usuariosGestionar],
    ambito: 'empresa',
  },
  {
    to: ROUTES.app.horario,
    etiqueta: 'Horario',
    permisos: [PERMISOS.configuracionGestionar],
    ambito: 'empresa',
  },
  {
    to: ROUTES.app.configuracion,
    etiqueta: 'Configuración',
    permisos: [PERMISOS.configuracionGestionar],
    ambito: 'empresa',
  },
  {
    to: ROUTES.app.reportes,
    etiqueta: 'Reportes',
    permisos: [PERMISOS.reportesCompletos],
    ambito: 'empresa',
  },
  {
    to: ROUTES.app.auditoria,
    etiqueta: 'Auditoría',
    permisos: [PERMISOS.auditoriaOperaciones],
    ambito: 'empresa',
  },
  {
    to: ROUTES.plataforma.empresas,
    etiqueta: 'Empresas',
    permisos: [PERMISOS.empresasGestionar],
    ambito: 'plataforma',
  },
  {
    to: ROUTES.plataforma.metricas,
    etiqueta: 'Métricas globales',
    permisos: [PERMISOS.plataformaReportes],
    ambito: 'plataforma',
  },
  {
    to: ROUTES.plataforma.auditoria,
    etiqueta: 'Auditoría global',
    permisos: [PERMISOS.plataformaReportes],
    ambito: 'plataforma',
  },
];

/** Menú del cliente en la barra pública. */
export const MENU_CLIENTE: ItemMenu[] = [
  { to: ROUTES.carrito, etiqueta: 'Carrito', permisos: [PERMISOS.pedidosCrear] },
  {
    to: ROUTES.misPedidos,
    etiqueta: 'Mis pedidos',
    permisos: [PERMISOS.pedidosVerPropios],
  },
  {
    to: ROUTES.misReservas,
    etiqueta: 'Mis reservas',
    permisos: [PERMISOS.reservasVerPropias],
  },
];
