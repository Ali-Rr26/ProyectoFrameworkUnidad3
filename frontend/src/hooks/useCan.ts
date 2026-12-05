import type { Permiso } from '../constants/permisos.constants';
import type { Perfil } from '../features/auth/types';
import { useAuth } from './useAuth';

/** `true` si el perfil tiene alguno de los permisos. */
export function tieneAlguno(usuario: Perfil | null, permisos: Permiso | Permiso[]): boolean {
  const lista = Array.isArray(permisos) ? permisos : [permisos];
  return usuario !== null && lista.some((p) => usuario.permisos.includes(p));
}

/** Solo oculta o muestra en la interfaz; la autorización real es del backend. */
export function useCan(permisos: Permiso | Permiso[]): boolean {
  return tieneAlguno(useAuth().usuario, permisos);
}
