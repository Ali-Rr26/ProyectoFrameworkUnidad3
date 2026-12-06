import type { TonoBadge } from '../components/ui';

/** Tono del Badge para estados de pedido, reserva y pago (el texto lo da el backend). */
const TONOS: Record<string, TonoBadge> = {
  pendiente: 'warning',
  en_revision: 'warning',
  por_reembolsar: 'warning',
  confirmado: 'info',
  confirmada: 'info',
  en_preparacion: 'info',
  en_curso: 'info',
  listo: 'primary',
  en_camino: 'primary',
  entregado: 'success',
  completada: 'success',
  aprobado: 'success',
  reembolsado: 'neutral',
  cancelado: 'danger',
  cancelada: 'danger',
  anulado: 'danger',
  rechazado: 'danger',
  rechazada: 'danger',
  no_asistio: 'danger',
};

export function tonoEstado(estado: string): TonoBadge {
  return TONOS[estado] ?? 'neutral';
}

/** Texto legible para estados sin etiqueta del backend (reportes, historial). */
export function etiquetaEstado(estado: string | null): string {
  if (!estado) return 'Creado';
  const texto = estado.replaceAll('_', ' ');
  return texto.charAt(0).toUpperCase() + texto.slice(1);
}
