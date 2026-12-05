import { Link } from 'react-router';
import { ROUTES } from '../../constants/routes.constants';

export function Marca() {
  return (
    <Link
      to={ROUTES.inicio}
      className="inline-flex min-h-11 items-center rounded-md text-lg font-bold text-link focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
    >
      Plataforma Cafeterías
    </Link>
  );
}
