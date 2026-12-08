import { Store } from 'lucide-react';
import { NavLink, Outlet } from 'react-router';
import { MENU_CLIENTE, MENU_PERSONAL } from '../../constants/navigation.constants';
import { ROUTES } from '../../constants/routes.constants';
import { useAuth } from '../../hooks/useAuth';
import { useCarrito } from '../../hooks/useCarrito';
import { cn } from '../../utils/cn';
import { menuPara } from '../../utils/menu';
import { AppShell } from './AppShell';
import type { ItemNavegacion } from './AppShell';
import { Marca } from './Marca';
import { ThemeToggle } from './ThemeToggle';
import { UsuarioMenu } from './UsuarioMenu';

const enlace = ({ isActive }: { isActive: boolean }) =>
  cn(
    'inline-flex min-h-11 items-center rounded-md px-3 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring',
    isActive
      ? 'font-semibold text-text underline decoration-primary decoration-2 underline-offset-4'
      : 'text-text hover:bg-surface-alt',
  );

const INICIO: ItemNavegacion = { to: ROUTES.inicio, etiqueta: 'Cafeterías', icono: Store };

/**
 * Cliente con sesión: mismo panel con menú lateral que el personal (AppShell).
 * Visitantes y personal (acceso a su panel): barra superior.
 */
export function PublicLayout() {
  const { usuario } = useAuth();
  const { cantidadTotal } = useCarrito();
  const cliente = usuario ? menuPara(usuario, MENU_CLIENTE) : [];
  const panel = menuPara(usuario, MENU_PERSONAL)[0];

  if (usuario && cliente.length > 0 && !panel) {
    const navegacion = [
      INICIO,
      ...cliente.map((i) => (i.to === ROUTES.carrito ? { ...i, insignia: cantidadTotal } : i)),
    ];
    return <AppShell navegacion={navegacion} rol={usuario.rol?.nombre} extra={<UsuarioMenu />} />;
  }

  // Visitante con productos en el carrito: también ve el carrito (el checkout pide sesión).
  const visibles = usuario ? cliente : cantidadTotal > 0 ? MENU_CLIENTE.slice(0, 1) : [];

  return (
    <div className="flex min-h-dvh flex-col">
      <header className="border-b border-border bg-surface">
        <nav
          aria-label="Principal"
          className="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-x-2 px-4 py-2"
        >
          <Marca />
          <div className="flex flex-wrap items-center gap-1">
            {visibles.map((i) => (
              <NavLink key={i.to} to={i.to} className={enlace}>
                {i.etiqueta}
                {i.to === ROUTES.carrito && cantidadTotal > 0 && (
                  <span className="ms-1 tabular-nums">({cantidadTotal})</span>
                )}
              </NavLink>
            ))}
            {panel && (
              <NavLink to={panel.to} className={enlace}>
                Panel
              </NavLink>
            )}
            <UsuarioMenu />
            <ThemeToggle />
          </div>
        </nav>
      </header>
      <main className="mx-auto w-full max-w-6xl flex-1 px-4 py-6">
        <Outlet />
      </main>
    </div>
  );
}
