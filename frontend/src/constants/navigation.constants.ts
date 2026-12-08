import {
  Armchair,
  BookOpen,
  Building2,
  CalendarCheck,
  CalendarDays,
  ChartColumn,
  ChartLine,
  ClipboardList,
  Clock,
  CreditCard,
  PackageCheck,
  ReceiptText,
  ScrollText,
  Settings,
  ShieldCheck,
  ShoppingCart,
  Sun,
  UserCog,
  TriangleAlert,
  Users,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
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
  /** Ícono del menú lateral (lucide-react). */
  icono: LucideIcon;
  permisos: Permiso[];
  /** Solo menú del personal; el del cliente no depende de empresa. */
  ambito?: 'empresa' | 'plataforma';
}

export const MENU_PERSONAL: ItemMenu[] = [
  {
    to: ROUTES.app.pedidos,
    etiqueta: 'Pedidos',
    icono: ClipboardList,
    permisos: [PERMISOS.pedidosVerTodos, PERMISOS.pedidosRepartir],
    ambito: 'empresa',
  },
  {
    to: ROUTES.app.pagos,
    etiqueta: 'Pagos',
    icono: CreditCard,
    permisos: [PERMISOS.pagosVerificar],
    ambito: 'empresa',
  },
  {
    to: ROUTES.app.reservas,
    etiqueta: 'Reservas',
    icono: CalendarDays,
    permisos: [PERMISOS.reservasVerTodas],
    ambito: 'empresa',
  },
  {
    to: ROUTES.app.excepciones,
    etiqueta: 'Excepciones',
    icono: TriangleAlert,
    permisos: [PERMISOS.reservasAprobar, PERMISOS.pagosReembolsar],
    ambito: 'empresa',
  },
  {
    to: ROUTES.app.disponibilidad,
    etiqueta: 'Disponibilidad',
    icono: PackageCheck,
    permisos: [PERMISOS.disponibilidadGestionar],
    ambito: 'empresa',
  },
  {
    to: ROUTES.app.hoy,
    etiqueta: 'Resumen del día',
    icono: Sun,
    permisos: [PERMISOS.reportesOperativos],
    ambito: 'empresa',
  },
  {
    to: ROUTES.app.catalogo,
    etiqueta: 'Catálogo',
    icono: BookOpen,
    permisos: [PERMISOS.catalogoGestionar],
    ambito: 'empresa',
  },
  {
    to: ROUTES.app.mesas,
    etiqueta: 'Mesas',
    icono: Armchair,
    permisos: [PERMISOS.catalogoGestionar],
    ambito: 'empresa',
  },
  {
    to: ROUTES.app.usuarios,
    etiqueta: 'Personal',
    icono: Users,
    permisos: [PERMISOS.usuariosGestionar],
    ambito: 'empresa',
  },
  {
    to: ROUTES.app.horario,
    etiqueta: 'Horario',
    icono: Clock,
    permisos: [PERMISOS.configuracionGestionar],
    ambito: 'empresa',
  },
  {
    to: ROUTES.app.configuracion,
    etiqueta: 'Configuración',
    icono: Settings,
    permisos: [PERMISOS.configuracionGestionar],
    ambito: 'empresa',
  },
  {
    to: ROUTES.app.reportes,
    etiqueta: 'Reportes',
    icono: ChartColumn,
    permisos: [PERMISOS.reportesCompletos],
    ambito: 'empresa',
  },
  {
    to: ROUTES.app.auditoria,
    etiqueta: 'Auditoría',
    icono: ShieldCheck,
    permisos: [PERMISOS.auditoriaOperaciones],
    ambito: 'empresa',
  },
  {
    to: ROUTES.plataforma.empresas,
    etiqueta: 'Empresas',
    icono: Building2,
    permisos: [PERMISOS.empresasGestionar],
    ambito: 'plataforma',
  },
  {
    to: ROUTES.plataforma.usuarios,
    etiqueta: 'Usuarios',
    icono: UserCog,
    permisos: [PERMISOS.usuariosGestionar],
    ambito: 'plataforma',
  },
  {
    to: ROUTES.plataforma.metricas,
    etiqueta: 'Métricas globales',
    icono: ChartLine,
    permisos: [PERMISOS.plataformaReportes],
    ambito: 'plataforma',
  },
  {
    to: ROUTES.plataforma.auditoria,
    etiqueta: 'Auditoría global',
    icono: ScrollText,
    permisos: [PERMISOS.plataformaReportes],
    ambito: 'plataforma',
  },
];

/** Pantallas de resumen por orden de preferencia para el inicio del personal. */
export const INICIO_PREFERIDO: string[] = [
  ROUTES.plataforma.metricas,
  ROUTES.app.hoy,
  ROUTES.app.pedidos,
];

/** Menú del cliente en la barra pública. */
export const MENU_CLIENTE: ItemMenu[] = [
  {
    to: ROUTES.carrito,
    etiqueta: 'Carrito',
    icono: ShoppingCart,
    permisos: [PERMISOS.pedidosCrear],
  },
  {
    to: ROUTES.misPedidos,
    etiqueta: 'Mis pedidos',
    icono: ReceiptText,
    permisos: [PERMISOS.pedidosVerPropios],
  },
  {
    to: ROUTES.misReservas,
    etiqueta: 'Mis reservas',
    icono: CalendarCheck,
    permisos: [PERMISOS.reservasVerPropias],
  },
];
