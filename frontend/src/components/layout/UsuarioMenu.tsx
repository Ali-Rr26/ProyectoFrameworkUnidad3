import { Link, useNavigate } from 'react-router';
import { MESSAGES } from '../../constants/messages.constants';
import { ROUTES } from '../../constants/routes.constants';
import { useAuth } from '../../hooks/useAuth';
import { Button } from '../ui';

const enlace =
  'inline-flex min-h-11 items-center rounded-md px-3 text-sm text-text hover:bg-surface-alt focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring';

/** Ingresar/Crear cuenta sin sesión; nombre y Cerrar sesión con sesión. */
export function UsuarioMenu() {
  const { usuario, salir } = useAuth();
  const navegar = useNavigate();

  if (!usuario) {
    return (
      <>
        <Link to={ROUTES.login} className={enlace}>
          {MESSAGES.ingresar}
        </Link>
        <Link to={ROUTES.registro} className={enlace}>
          {MESSAGES.registrarse}
        </Link>
      </>
    );
  }

  return (
    <>
      <span
        className="hidden max-w-40 truncate text-sm text-text-muted sm:inline"
        title={`${usuario.nombre} · ${usuario.rol?.nombre ?? ''}`}
      >
        {usuario.nombre}
      </span>
      <Button
        variant="ghost"
        size="sm"
        onClick={() => {
          void salir().then(() => navegar(ROUTES.inicio));
        }}
      >
        {MESSAGES.salir}
      </Button>
    </>
  );
}
