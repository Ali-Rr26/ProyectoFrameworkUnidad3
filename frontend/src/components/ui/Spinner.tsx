import { MESSAGES } from '../../constants/messages.constants';
import { cn } from '../../utils/cn';

interface SpinnerProps {
  etiqueta?: string;
  className?: string;
}

export function Spinner({ etiqueta = MESSAGES.cargando, className }: SpinnerProps) {
  return (
    <span role="status" className={cn('inline-flex items-center gap-2 text-text-muted', className)}>
      <span
        aria-hidden="true"
        className="size-5 animate-spin rounded-full border-2 border-current border-t-transparent"
      />
      <span className="sr-only">{etiqueta}</span>
    </span>
  );
}
