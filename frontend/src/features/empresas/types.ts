/** `GET /api/public/empresas` (EmpresaPublicaResource). */
export interface EmpresaPublica {
  uuid: string;
  nombre: string;
  slug: string;
  telefono: string | null;
  direccion: string | null;
  zona_horaria: string;
}

/** Estado del horario calculado por el backend en la hora de la cafetería (spec §1.4). */
export interface EstadoHorario {
  abierto: boolean;
  acepta_pedidos: boolean;
  cierra_a: string | null;
  proxima_apertura: string | null;
}

export interface EmpresaDetalle extends EmpresaPublica {
  horario: EstadoHorario;
}
