import { Coffee } from 'lucide-react';
import type { ReactNode } from 'react';
import { MESSAGES } from '../../constants/messages.constants';
import { cn } from '../../utils/cn';

interface AuthCardProps {
  titulo: string;
  subtitulo: string;
  children: ReactNode;
  /** Enlace a la otra pantalla (Ingresar ↔ Crear cuenta). */
  pie?: ReactNode;
  className?: string;
}

/** Tarjeta centrada para Ingresar y Crear cuenta: marca, título, formulario y pie. */
export function AuthCard({ titulo, subtitulo, children, pie, className }: AuthCardProps) {
  return (
    <div className="flex justify-center py-4 sm:py-8">
      <div
        className={cn(
          'w-full max-w-md rounded-xl border border-border bg-surface p-6 shadow-md sm:p-8',
          className,
        )}
      >
        <div className="mb-6 flex flex-col items-center gap-1 text-center">
          <Coffee aria-hidden="true" className="size-10 text-link" />
          <p className="text-lg font-bold text-link">{MESSAGES.appNombre}</p>
          <h1 className="text-2xl font-bold text-text">{titulo}</h1>
          <p className="text-sm text-text-muted">{subtitulo}</p>
        </div>
        {children}
        {pie && <div className="mt-6 text-center text-sm text-text-muted">{pie}</div>}
      </div>
    </div>
  );
}
