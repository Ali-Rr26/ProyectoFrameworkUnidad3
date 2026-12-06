import { useContext } from 'react';
import { CarritoContext } from '../context/carrito-context';
import type { CarritoContextValue } from '../context/carrito-context';

export function useCarrito(): CarritoContextValue {
  const contexto = useContext(CarritoContext);
  if (!contexto) throw new Error('useCarrito debe usarse dentro de <CarritoProvider>');
  return contexto;
}
