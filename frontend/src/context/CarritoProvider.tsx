import { useCallback, useEffect, useMemo, useState } from 'react';
import type { ReactNode } from 'react';
import type { Carrito, ItemCarrito } from '../features/carrito/types';
import { CarritoContext } from './carrito-context';

const CLAVE = 'carrito';
const VACIO: Carrito = { empresa: null, items: [] };

function leer(): Carrito {
  try {
    const guardado = JSON.parse(localStorage.getItem(CLAVE) ?? 'null') as Carrito | null;
    return guardado && Array.isArray(guardado.items) ? guardado : VACIO;
  } catch {
    return VACIO;
  }
}

/**
 * Estado del cliente (no es dato del servidor): productos elegidos antes de pedir.
 * Los precios son referenciales; el backend recalcula el total al crear el pedido.
 */
export function CarritoProvider({ children }: { children: ReactNode }) {
  const [carrito, setCarrito] = useState<Carrito>(leer);

  useEffect(() => {
    localStorage.setItem(CLAVE, JSON.stringify(carrito));
  }, [carrito]);

  const otraEmpresa = carrito.items.length > 0 ? carrito.empresa?.slug : undefined;

  /** Devuelve `false` si el carrito ya tiene productos de otra cafetería. */
  const agregar = useCallback(
    (empresa: { slug: string; nombre: string }, item: Omit<ItemCarrito, 'cantidad'>) => {
      if (otraEmpresa && otraEmpresa !== empresa.slug) return false;
      setCarrito((actual) => {
        const existente = actual.items.find((i) => i.producto === item.producto);
        const items = existente
          ? actual.items.map((i) =>
              i.producto === item.producto ? { ...i, cantidad: Math.min(i.cantidad + 1, 50) } : i,
            )
          : [...actual.items, { ...item, cantidad: 1 }];
        return { empresa, items };
      });
      return true;
    },
    [otraEmpresa],
  );

  const cambiarCantidad = useCallback((producto: string, cantidad: number) => {
    setCarrito((actual) => {
      const items =
        cantidad <= 0
          ? actual.items.filter((i) => i.producto !== producto)
          : actual.items.map((i) =>
              i.producto === producto ? { ...i, cantidad: Math.min(cantidad, 50) } : i,
            );
      return items.length === 0 ? VACIO : { ...actual, items };
    });
  }, []);

  const vaciar = useCallback(() => setCarrito(VACIO), []);

  const valor = useMemo(
    () => ({
      carrito,
      cantidadTotal: carrito.items.reduce((s, i) => s + i.cantidad, 0),
      subtotal: carrito.items.reduce((s, i) => s + Number(i.precio) * i.cantidad, 0),
      agregar,
      cambiarCantidad,
      vaciar,
    }),
    [carrito, agregar, cambiarCantidad, vaciar],
  );

  return <CarritoContext value={valor}>{children}</CarritoContext>;
}
