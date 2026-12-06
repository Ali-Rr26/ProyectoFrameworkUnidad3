import { Coffee } from 'lucide-react';
import { Link } from 'react-router';
import { MESSAGES } from '../../constants/messages.constants';
import { ROUTES } from '../../constants/routes.constants';
import { cn } from '../../utils/cn';

/** Logo y nombre; `colapsada` deja solo el ícono en escritorio (menú lateral colapsado). */
export function Marca({ colapsada = false }: { colapsada?: boolean }) {
  return (
    <Link
      to={ROUTES.inicio}
      title={colapsada ? MESSAGES.appNombre : undefined}
      className="inline-flex min-h-11 items-center gap-2 rounded-md text-lg font-bold whitespace-nowrap text-link focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
    >
      <Coffee aria-hidden="true" className="size-7 shrink-0" />
      <span className={cn(colapsada && 'lg:sr-only')}>{MESSAGES.appNombre}</span>
    </Link>
  );
}
