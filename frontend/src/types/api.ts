/** Colección paginada de Laravel (`{data, meta}`). */
export interface Paginado<T> {
  data: T[];
  meta: { current_page: number; last_page: number; total: number };
}

export interface HistorialItem {
  de: string | null;
  a: string;
  motivo: string | null;
  fecha: string;
}
