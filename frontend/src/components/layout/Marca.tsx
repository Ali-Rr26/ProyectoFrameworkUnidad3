import { Coffee } from 'lucide-react';
import { Link } from 'react-router';
import { MESSAGES } from '../../constants/messages.constants';
import { MENU_PERSONAL } from '../../constants/navigation.constants';
import { ROUTES } from '../../constants/routes.constants';
import { useAuth } from '../../hooks/useAuth';
import { cn } from '../../utils/cn';
import { inicioPara } from '../../utils/menu';

/**
 * Logo y nombre; lleva al inicio de cada rol (personal → su resumen; cliente y visitante → cafeterías).
 * `colapsada` deja solo el ícono en escritorio (menú lateral colapsado).
 */
export function Marca({ colapsada = false }: { colapsada?: boolean }) {
  const { usuario } = useAuth();
  return (
    <Link
      to={usuario ? inicioPara(usuario, MENU_PERSONAL) : ROUTES.inicio}
      title={colapsada ? MESSAGES.appNombre : undefined}
      className="inline-flex min-h-11 items-center gap-2 rounded-md text-lg font-bold whitespace-nowrap text-link focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
    >
      <Coffee aria-hidden="true" className="size-7 shrink-0" />
      <span className={cn(colapsada && 'lg:sr-only')}>{MESSAGES.appNombre}</span>
    </Link>
  );
}
