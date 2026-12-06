export interface Categoria {
  uuid: string;
  nombre: string;
  slug: string;
  orden: number;
  activa: boolean;
  productos_count?: number;
}

export interface Producto {
  uuid: string;
  categoria?: { uuid: string; nombre: string; slug: string };
  nombre: string;
  slug: string;
  descripcion: string | null;
  precio: string;
  stock: number | null;
  disponible: boolean;
  agotado: boolean;
  imagen_url: string | null;
}

export interface Mesa {
  uuid: string;
  numero: number;
  capacidad: number;
  zona: string | null;
  activa: boolean;
}

export interface ZonaEnvio {
  uuid: string;
  nombre: string;
  costo: string;
  activa: boolean;
}

export interface OpcionesEntrega {
  retiro: boolean;
  domicilio: boolean;
  pedido_minimo_domicilio: string | null;
  envio_gratis_desde: string | null;
  zonas: ZonaEnvio[];
}

export interface Direccion {
  uuid: string;
  alias: string;
  calle: string;
  referencia: string | null;
  telefono: string;
}
