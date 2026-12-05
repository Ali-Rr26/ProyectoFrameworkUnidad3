import { Badge } from '../../../components/ui';
import { MESSAGES } from '../../../constants/messages.constants';
import { formatearFecha, formatearHora } from '../../../utils/formato';
import type { EstadoHorario } from '../types';

interface EstadoAperturaProps {
  horario: EstadoHorario;
  zona: string;
}

/** Indicador «Abierto / Cerrado» con el dato del backend (hora de la cafetería). */
export function EstadoApertura({ horario, zona }: EstadoAperturaProps) {
  const detalle = horario.abierto
    ? horario.cierra_a && `Cierra a las ${formatearHora(horario.cierra_a, zona)}`
    : horario.proxima_apertura && `Abre ${formatearFecha(horario.proxima_apertura, zona)}`;

  return (
    <div className="flex flex-wrap items-center gap-2">
      <Badge tono={horario.abierto ? 'success' : 'danger'}>
        <span aria-hidden="true">{horario.abierto ? '●' : '○'}</span>
        {horario.abierto ? MESSAGES.abierto : MESSAGES.cerrado}
      </Badge>
      {detalle && <span className="text-sm text-text-muted">{detalle}</span>}
      {horario.abierto && !horario.acepta_pedidos && (
        <span className="text-sm text-warning">{MESSAGES.noAceptaPedidos}</span>
      )}
    </div>
  );
}
