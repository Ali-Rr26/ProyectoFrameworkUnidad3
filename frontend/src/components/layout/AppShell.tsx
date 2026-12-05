import { useId, useState } from 'react';
import type { ReactNode } from 'react';
import { NavLink, Outlet } from 'react-router';
import { MESSAGES } from '../../constants/messages.constants';
import { cn } from '../../utils/cn';
import { Button } from '../ui';
import { Marca } from './Marca';
import { ThemeToggle } from './ThemeToggle';

export interface ItemNavegacion {
  to: string;
  etiqueta: string;
}

interface AppShellProps {
  navegacion: ItemNavegacion[];
  /** Zona derecha de la barra (usuario, cerrar sesión): la completa la Fase 7. */
  extra?: ReactNode;
}

function Enlaces({ items, onNavegar }: { items: ItemNavegacion[]; onNavegar?: () => void }) {
  return (
    <ul className="flex flex-col gap-1">
      {items.map((item) => (
        <li key={item.to}>
          <NavLink
            to={item.to}
            onClick={onNavegar}
            className={({ isActive }) =>
              cn(
                'flex min-h-11 items-center rounded-md px-3 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring',
                isActive
                  ? 'border-s-4 border-primary bg-surface-alt font-semibold text-text'
                  : 'text-text hover:bg-surface-alt',
              )
            }
          >
            {item.etiqueta}
          </NavLink>
        </li>
      ))}
    </ul>
  );
}

/** Personal autenticado: sidebar en lg+, menú desplegable en móvil (reglas/07). */
export function AppShell({ navegacion, extra }: AppShellProps) {
  const [menuAbierto, setMenuAbierto] = useState(false);
  const menuId = useId();

  return (
    <div className="flex min-h-dvh flex-col">
      <header className="sticky top-0 z-30 border-b border-border bg-surface">
        <div className="flex items-center justify-between gap-2 px-4 py-2">
          <div className="flex items-center gap-2">
            <Button
              variant="ghost"
              size="sm"
              className="lg:hidden"
              aria-expanded={menuAbierto}
              aria-controls={menuId}
              aria-label={menuAbierto ? MESSAGES.cerrarMenu : MESSAGES.abrirMenu}
              onClick={() => setMenuAbierto((v) => !v)}
            >
              <span aria-hidden="true">{menuAbierto ? '✕' : '☰'}</span>
            </Button>
            <Marca />
          </div>
          <div className="flex items-center gap-2">
            {extra}
            <ThemeToggle />
          </div>
        </div>
        {menuAbierto && (
          <nav id={menuId} aria-label="Secciones" className="border-t border-border p-2 lg:hidden">
            <Enlaces items={navegacion} onNavegar={() => setMenuAbierto(false)} />
          </nav>
        )}
      </header>
      <div className="flex flex-1">
        <nav
          aria-label="Secciones"
          className="hidden w-64 shrink-0 border-e border-border bg-surface p-3 lg:block"
        >
          <Enlaces items={navegacion} />
        </nav>
        <main className="min-w-0 flex-1 px-4 py-6 lg:px-8">
          <Outlet />
        </main>
      </div>
    </div>
  );
}
