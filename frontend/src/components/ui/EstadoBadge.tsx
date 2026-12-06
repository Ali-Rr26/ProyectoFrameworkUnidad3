import { etiquetaEstado, tonoEstado } from '../../utils/estados';
import { Badge } from './Badge';

/** Estado de pedido, reserva o pago con su tono; usa la etiqueta del backend si existe. */
export function EstadoBadge({ estado, etiqueta }: { estado: string; etiqueta?: string }) {
  return <Badge tono={tonoEstado(estado)}>{etiqueta ?? etiquetaEstado(estado)}</Badge>;
}
