import { MENU_PERSONAL } from '../../constants/navigation.constants';
import { useAuth } from '../../hooks/useAuth';
import { menuPara } from '../../utils/menu';
import { AppShell } from './AppShell';
import { UsuarioMenu } from './UsuarioMenu';

/** Panel del personal y del Superadmin: solo los ítems que sus permisos permiten. */
export function PanelLayout() {
  const { usuario } = useAuth();
  return (
    <AppShell
      navegacion={menuPara(usuario, MENU_PERSONAL)}
      titulo={usuario?.empresa?.nombre ?? 'Administración de la plataforma'}
      rol={usuario?.rol?.nombre}
      extra={<UsuarioMenu />}
    />
  );
}
