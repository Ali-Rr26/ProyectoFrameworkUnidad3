import { ChevronsLeft, ChevronsRight, Menu, X } from 'lucide-react';
import { useEffect, useId, useState } from 'react';
import type { ReactNode } from 'react';
import { NavLink, Outlet } from 'react-router';
import { MESSAGES } from '../../constants/messages.constants';
import type { ItemMenu } from '../../constants/navigation.constants';
import { cn } from '../../utils/cn';
import { Button } from '../ui';
import { Marca } from './Marca';
import { ThemeToggle } from './ThemeToggle';

export type ItemNavegacion = Pick<ItemMenu, 'to' | 'etiqueta' | 'icono'> & {
  /** Contador junto al ítem (p. ej. productos en el carrito). */
  insignia?: number;
};

interface AppShellProps {
  navegacion: ItemNavegacion[];
  /** Texto junto a los botones del menú (p. ej. la empresa del usuario). */
  titulo?: string;
  /** Rol del usuario, al pie del menú lateral. */
  rol?: string;
  /** Zona derecha de la barra (menú de usuario). */
  extra?: ReactNode;
}

/** En escritorio el menú arranca colapsado; la preferencia se recuerda. */
const CLAVE_COLAPSADO = 'menuColapsado';

function Enlaces({
  items,
  colapsado,
  onNavegar,
}: {
  items: ItemNavegacion[];
  colapsado: boolean;
  onNavegar: () => void;
}) {
  return (
    <ul className="flex flex-col gap-1">
      {items.map(({ to, etiqueta, icono: Icono, insignia }) => (
        <li key={to}>
          <NavLink
            to={to}
            end={to === '/'}
            onClick={onNavegar}
            title={colapsado ? etiqueta : undefined}
            className={({ isActive }) =>
              cn(
                'relative flex min-h-11 items-center gap-3 rounded-md px-3 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring',
                colapsado && 'lg:justify-center lg:px-0',
                isActive
                  ? 'border-s-4 border-primary bg-surface-alt font-semibold text-text'
                  : 'text-text hover:bg-surface-alt',
              )
            }
          >
            <Icono aria-hidden="true" className="size-5 shrink-0" />
            <span className={cn('truncate', colapsado && 'lg:sr-only')}>{etiqueta}</span>
            {!!insignia && (
              <span
                className={cn(
                  'ms-auto min-w-6 rounded-full border border-primary bg-surface px-1.5 text-center text-xs font-semibold tabular-nums',
                  colapsado && 'lg:absolute lg:-top-1 lg:end-1 lg:ms-0',
                )}
              >
                {insignia}
              </span>
            )}
          </NavLink>
        </li>
      ))}
    </ul>
  );
}

/**
 * Panel autenticado (reglas/07): barra superior fija; menú lateral y contenido con scroll propio.
 * Escritorio (lg+): menú colapsable a íconos. Pantallas menores: panel deslizable, siempre expandido.
 */
export function AppShell({ navegacion, titulo, rol, extra }: AppShellProps) {
  const [abierto, setAbierto] = useState(false);
  const [colapsado, setColapsado] = useState(
    () => localStorage.getItem(CLAVE_COLAPSADO) !== 'false',
  );
  const menuId = useId();

  useEffect(() => {
    localStorage.setItem(CLAVE_COLAPSADO, String(colapsado));
  }, [colapsado]);

  useEffect(() => {
    if (!abierto) return;
    const alPulsar = (e: KeyboardEvent) => e.key === 'Escape' && setAbierto(false);
    document.addEventListener('keydown', alPulsar);
    return () => document.removeEventListener('keydown', alPulsar);
  }, [abierto]);

  const cerrar = () => setAbierto(false);

  return (
    <div className="flex h-dvh overflow-hidden">
      {abierto && (
        <div
          aria-hidden="true"
          className="fixed inset-0 z-30 bg-black/20 backdrop-blur-sm lg:hidden"
          onClick={cerrar}
        />
      )}

      <aside
        id={menuId}
        className={cn(
          'fixed inset-y-0 start-0 z-40 flex w-64 shrink-0 flex-col border-e border-border bg-surface transition-[translate,width] duration-300 lg:static lg:translate-x-0',
          abierto ? 'translate-x-0' : 'max-lg:invisible -translate-x-full',
          colapsado ? 'lg:w-20' : 'lg:w-64',
        )}
      >
        <div
          className={cn(
            'flex h-16 shrink-0 items-center justify-between gap-2 border-b border-border px-4',
            colapsado && 'lg:justify-center lg:px-2',
          )}
        >
          <Marca colapsada={colapsado} />
          <Button
            variant="ghost"
            size="sm"
            className="lg:hidden"
            aria-label={MESSAGES.cerrarMenu}
            onClick={cerrar}
          >
            <X aria-hidden="true" className="size-5" />
          </Button>
        </div>

        <nav aria-label="Secciones" className="flex-1 overflow-y-auto p-2">
          <Enlaces items={navegacion} colapsado={colapsado} onNavegar={cerrar} />
        </nav>

        {rol && (
          <p
            className={cn(
              'shrink-0 border-t border-border p-3 text-xs text-text-muted',
              colapsado && 'lg:truncate lg:text-center',
            )}
            title={colapsado ? `${MESSAGES.conectadoComo} ${rol}` : undefined}
          >
            <span className={cn(colapsado && 'lg:sr-only')}>{MESSAGES.conectadoComo} </span>
            <span className="font-semibold text-text uppercase">{rol}</span>
          </p>
        )}
      </aside>

      <div className="flex min-w-0 flex-1 flex-col">
        <header className="flex h-16 shrink-0 items-center justify-between gap-2 border-b border-border bg-surface px-4">
          <div className="flex min-w-0 items-center gap-2">
            <Button
              variant="ghost"
              size="sm"
              className="lg:hidden"
              aria-expanded={abierto}
              aria-controls={menuId}
              aria-label={MESSAGES.abrirMenu}
              onClick={() => setAbierto(true)}
            >
              <Menu aria-hidden="true" className="size-5" />
            </Button>
            <Button
              variant="ghost"
              size="sm"
              className="max-lg:hidden"
              aria-expanded={!colapsado}
              aria-controls={menuId}
              aria-label={colapsado ? MESSAGES.expandirMenu : MESSAGES.colapsarMenu}
              title={colapsado ? MESSAGES.expandirMenu : MESSAGES.colapsarMenu}
              onClick={() => setColapsado((v) => !v)}
            >
              {colapsado ? (
                <ChevronsRight aria-hidden="true" className="size-5" />
              ) : (
                <ChevronsLeft aria-hidden="true" className="size-5" />
              )}
            </Button>
            {titulo && (
              <p className="hidden truncate font-medium text-text-muted sm:block">{titulo}</p>
            )}
          </div>
          <div className="flex shrink-0 items-center gap-2">
            {extra}
            <ThemeToggle />
          </div>
        </header>
        <main className="relative min-w-0 flex-1 overflow-x-hidden overflow-y-auto px-4 py-6 lg:px-8">
          <Outlet />
        </main>
      </div>
    </div>
  );
}
