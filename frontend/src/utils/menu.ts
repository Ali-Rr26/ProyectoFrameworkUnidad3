import type { ItemMenu } from '../constants/navigation.constants';
import { ROUTES } from '../constants/routes.constants';
import type { Perfil } from '../features/auth/types';
import { tieneAlguno } from '../hooks/useCan';

/** Ítems del menú visibles para el usuario según sus permisos y su ámbito. */
export function menuPara(usuario: Perfil | null, items: ItemMenu[]): ItemMenu[] {
  if (!usuario) return [];
  const ambito = usuario.empresa ? 'empresa' : 'plataforma';
  return items.filter(
    (i) => (!i.ambito || i.ambito === ambito) && tieneAlguno(usuario, i.permisos),
  );
}

/** Pantalla inicial según el rol: personal → primer ítem de su menú; cliente → inicio. */
export function inicioPara(usuario: Perfil, menuPersonal: ItemMenu[]): string {
  if (usuario.rol?.slug === 'cliente') return ROUTES.inicio;
  return menuPara(usuario, menuPersonal)[0]?.to ?? ROUTES.inicio;
}
