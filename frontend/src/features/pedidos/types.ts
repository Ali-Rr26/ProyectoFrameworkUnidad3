import type { HistorialItem } from '../../types/api';
import type { Pago } from '../pagos/types';

export type EstadoPedido =
  | 'pendiente'
  | 'confirmado'
  | 'en_preparacion'
  | 'listo'
  | 'en_camino'
  | 'entregado'
  | 'cancelado'
  | 'anulado';

export type TipoEntrega = 'retiro' | 'domicilio';
export type MetodoPago = 'tarjeta' | 'transferencia' | 'efectivo';

export interface Pedido {
  uuid: string;
  codigo: string;
  estado: EstadoPedido;
  estado_etiqueta: string;
  puede_cancelar: boolean;
  tipo_entrega: TipoEntrega;
  subtotal: string;
  costo_envio: string;
  total: string;
  direccion_entrega: {
    alias: string;
    calle: string;
    referencia: string | null;
    telefono: string;
  } | null;
  repartidor?: { uuid: string; nombre: string; telefono: string | null } | null;
  notas: string | null;
  empresa?: { nombre: string; slug: string };
  cliente?: { nombre: string; email: string; telefono: string | null };
  items?: {
    producto: { uuid: string; nombre: string };
    cantidad: number;
    precio_unitario: string;
    subtotal: string;
  }[];
  pago?: Pago | null;
  historial?: HistorialItem[];
  created_at: string;
}

export interface NuevoPedido {
  items: { producto: string; cantidad: number }[];
  metodo_pago: MetodoPago;
  tipo_entrega: TipoEntrega;
  zona?: string;
  direccion?: string;
  notas?: string;
}

export interface DatosTarjeta {
  numero: string;
  cvv: string;
  vencimiento: string;
  titular: string;
}
