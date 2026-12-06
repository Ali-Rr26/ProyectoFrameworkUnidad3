export interface RegistroAuditoria {
  uuid: string;
  accion: string;
  entidad: string | null;
  usuario?: { nombre: string; email: string } | null;
  empresa?: { nombre: string; slug: string } | null;
  antes: Record<string, unknown> | null;
  despues: Record<string, unknown> | null;
  ip: string | null;
  fecha: string;
}

export interface ReporteHoy {
  fecha: string;
  pedidos_por_estado: { estado: string; total: number }[];
  ventas: { pedidos: number; total: string };
  reservas_por_estado: { estado: string; total: number }[];
  mesas_ocupadas_ahora: number;
  mesas_activas: number;
}
