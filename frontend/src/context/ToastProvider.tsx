import { useCallback, useMemo, useRef, useState } from 'react';
import type { ReactNode } from 'react';
import { Toast } from '../components/ui/Toast';
import { ToastContext } from './toast-context';
import type { TonoToast } from './toast-context';

interface ToastItem {
  id: number;
  mensaje: string;
  tono: TonoToast;
}

const DURACION_MS = 5000;

/** Avisos breves tras una acción (pedido creado, error al guardar…). */
export function ToastProvider({ children }: { children: ReactNode }) {
  const [toasts, setToasts] = useState<ToastItem[]>([]);
  const siguiente = useRef(0);

  const cerrar = useCallback((id: number) => setToasts((t) => t.filter((x) => x.id !== id)), []);

  const mostrar = useCallback(
    (mensaje: string, tono: TonoToast = 'info') => {
      const id = ++siguiente.current;
      setToasts((t) => [...t, { id, mensaje, tono }]);
      window.setTimeout(() => cerrar(id), DURACION_MS);
    },
    [cerrar],
  );

  const valor = useMemo(() => ({ mostrar }), [mostrar]);

  return (
    <ToastContext value={valor}>
      {children}
      <div className="pointer-events-none fixed inset-x-0 bottom-0 z-50 flex flex-col items-center gap-2 p-4 sm:items-end">
        {toasts.map((t) => (
          <Toast key={t.id} mensaje={t.mensaje} tono={t.tono} onCerrar={() => cerrar(t.id)} />
        ))}
      </div>
    </ToastContext>
  );
}
