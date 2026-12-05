import type { Permiso } from '../../constants/permisos.constants';

/** GET /api/auth/me (PerfilResource). */
export interface Perfil {
  uuid: string;
  nombre: string;
  email: string;
  telefono: string | null;
  activo: boolean;
  rol?: { slug: string; nombre: string };
  empresa?: { uuid: string; nombre: string; slug: string } | null;
  permisos: Permiso[];
}
