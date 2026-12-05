import { useEffect, useId, useRef } from 'react';
import type { ReactNode } from 'react';
import { MESSAGES } from '../../constants/messages.constants';
import { Button } from './Button';

interface ModalProps {
  abierto: boolean;
  onCerrar: () => void;
  titulo: string;
  children: ReactNode;
  pie?: ReactNode;
}

/**
 * `<dialog>` nativo: atrapa el foco, cierra con Escape y devuelve el foco al cerrar.
 * Pantalla completa en móvil; centrado con ancho máximo en md+.
 */
export function Modal({ abierto, onCerrar, titulo, children, pie }: ModalProps) {
  const ref = useRef<HTMLDialogElement>(null);
  const tituloId = useId();

  useEffect(() => {
    const dialogo = ref.current;
    if (!dialogo) return;
    if (abierto && !dialogo.open) dialogo.showModal?.();
    if (!abierto && dialogo.open) dialogo.close?.();
  }, [abierto]);

  return (
    <dialog
      ref={ref}
      aria-labelledby={tituloId}
      onCancel={(e) => {
        e.preventDefault();
        onCerrar();
      }}
      className="m-0 h-dvh max-h-none w-full max-w-none bg-surface p-0 text-text backdrop:bg-black/50 md:m-auto md:h-auto md:max-h-[85dvh] md:max-w-lg md:rounded-lg md:border md:border-border"
    >
      {abierto && (
        <div className="flex h-full flex-col">
          <header className="flex items-center justify-between gap-2 border-b border-border p-4">
            <h2 id={tituloId} className="text-lg font-semibold">
              {titulo}
            </h2>
            <Button variant="ghost" size="sm" aria-label={MESSAGES.cerrar} onClick={onCerrar}>
              <span aria-hidden="true">✕</span>
            </Button>
          </header>
          <div className="flex-1 overflow-y-auto p-4">{children}</div>
          {pie && (
            <footer className="flex flex-wrap justify-end gap-2 border-t border-border p-4">
              {pie}
            </footer>
          )}
        </div>
      )}
    </dialog>
  );
}
