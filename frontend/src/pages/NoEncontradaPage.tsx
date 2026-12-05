import { Link } from 'react-router';
import { EmptyState } from '../components/ui';
import { MESSAGES } from '../constants/messages.constants';
import { ROUTES } from '../constants/routes.constants';

export default function NoEncontradaPage() {
  return (
    <EmptyState
      titulo={MESSAGES.paginaNoEncontrada}
      accion={
        <Link to={ROUTES.inicio} className="text-link underline">
          {MESSAGES.volverInicio}
        </Link>
      }
    />
  );
}
