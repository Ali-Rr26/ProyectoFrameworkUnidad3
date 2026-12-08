import { INICIO_PREFERIDO } from '../constants/navigation.constants';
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

/**
 * Pantalla inicial: cliente → inicio; personal → el primer resumen al que tenga acceso
 * (Métricas globales, Resumen del día, Pedidos) o, si no, el primer ítem de su menú.
 */
export function inicioPara(usuario: Perfil, menuPersonal: ItemMenu[]): string {
  if (usuario.rol?.slug === 'cliente') return ROUTES.inicio;
  const menu = menuPara(usuario, menuPersonal);
  return (
    INICIO_PREFERIDO.find((ruta) => menu.some((i) => i.to === ruta)) ?? menu[0]?.to ?? ROUTES.inicio
  );
}
