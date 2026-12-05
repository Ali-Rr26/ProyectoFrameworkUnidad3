import { MESSAGES } from '../../constants/messages.constants';
import { Button } from './Button';

interface ErrorStateProps {
  mensaje: string;
  onReintentar?: () => void;
  reintentando?: boolean;
}

export function ErrorState({ mensaje, onReintentar, reintentando = false }: ErrorStateProps) {
  return (
    <div
      role="alert"
      className="flex flex-col items-start gap-3 rounded-lg border border-danger bg-surface p-4"
    >
      <p className="text-danger">{mensaje}</p>
      {onReintentar && (
        <Button variant="secondary" size="sm" onClick={onReintentar} cargando={reintentando}>
          {MESSAGES.retry}
        </Button>
      )}
    </div>
  );
}
