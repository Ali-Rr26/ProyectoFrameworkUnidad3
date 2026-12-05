export interface Empresa {
  uuid: string;
  nombre: string;
  slug: string;
  ruc: string;
  email: string;
  telefono: string | null;
  direccion: string | null;
  zona_horaria: string;
  activa: boolean;
}

export interface MetricaEmpresa {
  nombre: string;
  slug: string;
  activa: boolean;
  pedidos: number;
  ventas: string;
  reservas: number;
  no_asistio: number;
}
