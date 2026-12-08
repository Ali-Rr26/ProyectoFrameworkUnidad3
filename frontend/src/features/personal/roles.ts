import type { OpcionSelect } from '../../components/ui';

/** Roles que el Administrador asigna en su empresa (el backend valida con `slugsAsignablesPor`). */
export const ROLES_PERSONAL: OpcionSelect[] = [
  { valor: 'supervisor', etiqueta: 'Supervisor' },
  { valor: 'operador', etiqueta: 'Operador' },
  { valor: 'repartidor', etiqueta: 'Repartidor' },
];

/** El Superadmin, además, puede crear Administradores. */
export const ROLES_PLATAFORMA: OpcionSelect[] = [
  { valor: 'administrador', etiqueta: 'Administrador' },
  ...ROLES_PERSONAL,
];
