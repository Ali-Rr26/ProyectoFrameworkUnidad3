import type { HistorialItem } from '../../types/api';

export type EstadoReserva =
  'pendiente' | 'confirmada' | 'en_curso' | 'completada' | 'no_asistio' | 'rechazada' | 'cancelada';

export interface Reserva {
  uuid: string;
  codigo: string;
  estado: EstadoReserva;
  estado_etiqueta: string;
  puede_cancelar: boolean;
  personas: number;
  inicio: string;
  fin: string;
  notas: string | null;
  empresa?: { nombre: string; slug: string };
  cliente?: { nombre: string; email: string; telefono: string | null };
  mesas?: { uuid: string; numero: number; capacidad: number; activa: boolean }[];
  historial?: HistorialItem[];
}

export interface Franja {
  inicio: string;
  fin: string;
  disponible: boolean;
  requiere_aprobacion: boolean;
}
