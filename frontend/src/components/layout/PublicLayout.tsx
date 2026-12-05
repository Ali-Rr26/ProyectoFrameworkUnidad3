import { Outlet } from 'react-router';
import { Marca } from './Marca';
import { ThemeToggle } from './ThemeToggle';

/** Visitantes y clientes: barra superior simple. */
export function PublicLayout() {
  return (
    <div className="flex min-h-dvh flex-col">
      <header className="border-b border-border bg-surface">
        <nav
          aria-label="Principal"
          className="mx-auto flex max-w-6xl items-center justify-between gap-2 px-4 py-2"
        >
          <Marca />
          <ThemeToggle />
        </nav>
      </header>
      <main className="mx-auto w-full max-w-6xl flex-1 px-4 py-6">
        <Outlet />
      </main>
    </div>
  );
}
