import { MESSAGES } from '../../constants/messages.constants';
import { Button } from './Button';

interface PaginationProps {
  pagina: number;
  ultima: number;
  onCambiar: (pagina: number) => void;
}

export function Pagination({ pagina, ultima, onCambiar }: PaginationProps) {
  if (ultima <= 1) return null;
  return (
    <nav aria-label="Paginación" className="mt-4 flex items-center justify-center gap-3">
      <Button
        variant="secondary"
        size="sm"
        disabled={pagina <= 1}
        onClick={() => onCambiar(pagina - 1)}
      >
        {MESSAGES.anterior}
      </Button>
      <span className="text-sm text-text-muted">
        {pagina} / {ultima}
      </span>
      <Button
        variant="secondary"
        size="sm"
        disabled={pagina >= ultima}
        onClick={() => onCambiar(pagina + 1)}
      >
        {MESSAGES.siguiente}
      </Button>
    </nav>
  );
}
