import { LogOut } from 'lucide-react';
import { useEffect, useId, useRef, useState } from 'react';
import { Link, useNavigate } from 'react-router';
import { MESSAGES } from '../../constants/messages.constants';
import { ROUTES } from '../../constants/routes.constants';
import { useAuth } from '../../hooks/useAuth';
import { useCarrito } from '../../hooks/useCarrito';
import { Badge, ConfirmModal } from '../ui';

const enlace =
  'inline-flex min-h-11 items-center rounded-md px-3 text-sm text-text hover:bg-surface-alt focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring';

function iniciales(nombre: string): string {
  return nombre
    .split(/\s+/)
    .filter(Boolean)
    .slice(0, 2)
    .map((p) => p[0]?.toUpperCase())
    .join('');
}

/**
 * Sin sesión: Ingresar / Crear cuenta. Con sesión: rol visible y menú desplegable
 * (nombre, correo, empresa y Cerrar sesión). Si hay productos en el carrito se pide
 * confirmación, porque el carrito se guarda en el navegador y se vacía al salir.
 */
export function UsuarioMenu() {
  const { usuario, salir } = useAuth();
  const { cantidadTotal, vaciar } = useCarrito();
  const navegar = useNavigate();
  const [abierto, setAbierto] = useState(false);
  const [confirmando, setConfirmando] = useState(false);
  const [saliendo, setSaliendo] = useState(false);
  const contenedor = useRef<HTMLDivElement>(null);
  const menuId = useId();

  useEffect(() => {
    if (!abierto) return;
    const fuera = (e: MouseEvent) => {
      if (!contenedor.current?.contains(e.target as Node)) setAbierto(false);
    };
    const escape = (e: KeyboardEvent) => e.key === 'Escape' && setAbierto(false);
    document.addEventListener('mousedown', fuera);
    document.addEventListener('keydown', escape);
    return () => {
      document.removeEventListener('mousedown', fuera);
      document.removeEventListener('keydown', escape);
    };
  }, [abierto]);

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

  const cerrarSesion = async () => {
    setSaliendo(true);
    try {
      vaciar();
      await salir();
    } finally {
      setSaliendo(false);
      setConfirmando(false);
      navegar(ROUTES.login, { replace: true });
    }
  };

  const pedirSalida = () => {
    setAbierto(false);
    if (cantidadTotal > 0) setConfirmando(true);
    else void cerrarSesion();
  };

  return (
    <>
      {usuario.rol && (
        <Badge tono="primary" className="max-md:hidden">
          {usuario.rol.nombre}
        </Badge>
      )}
      <div className="relative" ref={contenedor}>
        <button
          type="button"
          aria-label={`${MESSAGES.menuUsuario}: ${usuario.nombre}`}
          aria-expanded={abierto}
          aria-controls={menuId}
          title={usuario.nombre}
          onClick={() => setAbierto((v) => !v)}
          className="flex size-11 items-center justify-center rounded-full border border-border-input bg-surface-alt text-sm font-semibold text-text hover:border-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
        >
          <span aria-hidden="true">{iniciales(usuario.nombre)}</span>
        </button>
        {abierto && (
          <div
            id={menuId}
            className="absolute end-0 top-full z-50 mt-2 w-64 rounded-lg border border-border bg-surface p-2 shadow-lg"
          >
            <div className="border-b border-border px-2 pb-2">
              <p className="font-semibold break-words text-text">{usuario.nombre}</p>
              <p className="text-sm break-all text-text-muted">{usuario.email}</p>
              {usuario.empresa && (
                <p className="mt-1 text-sm text-text-muted">{usuario.empresa.nombre}</p>
              )}
              {usuario.rol && (
                <Badge tono="primary" className="mt-2 md:hidden">
                  {usuario.rol.nombre}
                </Badge>
              )}
            </div>
            <button
              type="button"
              onClick={pedirSalida}
              className="mt-2 flex min-h-11 w-full items-center gap-2 rounded-md px-2 text-start text-sm font-semibold text-danger hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
            >
              <LogOut aria-hidden="true" className="size-4" />
              {MESSAGES.salir}
            </button>
          </div>
        )}
      </div>
      <ConfirmModal
        abierto={confirmando}
        titulo={MESSAGES.salir}
        textoConfirmar={MESSAGES.salir}
        peligro
        cargando={saliendo}
        onConfirmar={() => void cerrarSesion()}
        onCerrar={() => setConfirmando(false)}
      >
        <p>{MESSAGES.salirConCarrito(cantidadTotal)}</p>
      </ConfirmModal>
    </>
  );
}
