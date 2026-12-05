import { Navigate } from 'react-router';
import { MENU_PERSONAL } from '../constants/navigation.constants';
import { useAuth } from '../hooks/useAuth';
import { inicioPara } from '../utils/menu';

/** `/app` y `/plataforma` llevan a la primera pantalla que el usuario tiene permitida. */
export function InicioPanel() {
  const { usuario } = useAuth();
  return usuario ? <Navigate to={inicioPara(usuario, MENU_PERSONAL)} replace /> : null;
}
