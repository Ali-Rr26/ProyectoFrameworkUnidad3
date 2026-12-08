export interface Usuario {
  uuid: string;
  nombre: string;
  email: string;
  telefono: string | null;
  activo: boolean;
  rol?: { slug: string; nombre: string };
  /** Solo en el listado de plataforma. */
  empresa?: { uuid: string; nombre: string; slug: string } | null;
}
