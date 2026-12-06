export interface ItemCarrito {
  producto: string;
  nombre: string;
  precio: string;
  cantidad: number;
}

/** Carrito de una sola cafetería (el pedido se crea por empresa). */
export interface Carrito {
  empresa: { slug: string; nombre: string } | null;
  items: ItemCarrito[];
}
