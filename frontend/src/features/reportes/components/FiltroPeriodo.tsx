import { Input } from '../../../components/ui';
import type { Periodo } from '../../../services/administracion.service';

/** Desde/hasta (`YYYY-MM-DD`); el backend aplica por defecto los últimos 30 días. */
export function FiltroPeriodo({
  periodo,
  onCambiar,
}: {
  periodo: Periodo;
  onCambiar: (p: Periodo) => void;
}) {
  return (
    <div className="grid gap-4 sm:grid-cols-2 md:max-w-xl">
      <Input
        label="Desde"
        type="date"
        value={periodo.desde ?? ''}
        onChange={(e) => onCambiar({ ...periodo, desde: e.target.value || undefined })}
      />
      <Input
        label="Hasta"
        type="date"
        value={periodo.hasta ?? ''}
        onChange={(e) => onCambiar({ ...periodo, hasta: e.target.value || undefined })}
      />
    </div>
  );
}
