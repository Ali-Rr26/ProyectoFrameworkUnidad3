export interface Usuario {
  uuid: string;
  nombre: string;
  email: string;
  telefono: string | null;
  activo: boolean;
  rol?: { slug: string; nombre: string };
}
