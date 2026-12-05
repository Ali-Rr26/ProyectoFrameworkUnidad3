import { MESSAGES } from '../../constants/messages.constants';
import type { TonoToast } from '../../context/toast-context';
import { cn } from '../../utils/cn';
import { Button } from './Button';

const TONOS: Record<TonoToast, string> = {
  success: 'border-success',
  danger: 'border-danger',
  info: 'border-info',
};

interface ToastProps {
  mensaje: string;
  tono: TonoToast;
  onCerrar: () => void;
}

export function Toast({ mensaje, tono, onCerrar }: ToastProps) {
  return (
    <div
      role={tono === 'danger' ? 'alert' : 'status'}
      className={cn(
        'pointer-events-auto flex w-full max-w-sm items-center gap-2 rounded-lg border-s-4 bg-surface p-3 text-text shadow-lg ring-1 ring-border',
        TONOS[tono],
      )}
    >
      <p className="flex-1 text-sm">{mensaje}</p>
      <Button variant="ghost" size="sm" aria-label={MESSAGES.cerrar} onClick={onCerrar}>
        <span aria-hidden="true">✕</span>
      </Button>
    </div>
  );
}
