import { createContext } from 'react';
import type { Carrito, ItemCarrito } from '../features/carrito/types';

export interface CarritoContextValue {
  carrito: Carrito;
  cantidadTotal: number;
  subtotal: number;
  agregar: (
    empresa: { slug: string; nombre: string },
    item: Omit<ItemCarrito, 'cantidad'>,
  ) => boolean;
  cambiarCantidad: (producto: string, cantidad: number) => void;
  vaciar: () => void;
}

export const CarritoContext = createContext<CarritoContextValue | null>(null);
