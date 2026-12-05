import type { ReactNode } from 'react';
import { EmptyState } from '../components/ui';
import { MESSAGES } from '../constants/messages.constants';
import type { Permiso } from '../constants/permisos.constants';
import { useCan } from '../hooks/useCan';

/** Va dentro de RequireAuth: sin el permiso muestra «sin acceso» (el backend respondería 403). */
export function RequirePermission({
  permisos,
  children,
}: {
  permisos: Permiso | Permiso[];
  children: ReactNode;
}) {
  return useCan(permisos) ? children : <EmptyState titulo={MESSAGES.sinAcceso} />;
}
