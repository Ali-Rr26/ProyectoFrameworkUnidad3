export type EstadoPago =
  'pendiente' | 'en_revision' | 'aprobado' | 'rechazado' | 'por_reembolsar' | 'reembolsado';

export interface Pago {
  uuid: string;
  metodo: 'tarjeta' | 'transferencia' | 'efectivo';
  estado: EstadoPago;
  estado_etiqueta: string;
  monto: string;
  ultimos4: string | null;
  referencia: string | null;
  tiene_comprobante: boolean;
  motivo_rechazo?: string | null;
  pedido?: { uuid: string; codigo: string; estado: string };
  created_at: string;
}
