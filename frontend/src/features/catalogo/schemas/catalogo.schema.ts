import { z } from 'zod';

const entero = (min: number, max: number) =>
  z.number({ error: 'Ingrese un número.' }).int().min(min).max(max);

export const categoriaSchema = z.object({
  nombre: z.string().trim().min(2, 'Mínimo 2 caracteres.').max(80),
  orden: entero(0, 9999),
  activa: z.boolean(),
});
export type CategoriaForm = z.infer<typeof categoriaSchema>;

export const productoSchema = z.object({
  categoria: z.string().min(1, 'Elija una categoría.'),
  nombre: z.string().trim().min(2, 'Mínimo 2 caracteres.').max(120),
  descripcion: z.string().max(500).optional(),
  precio: z.number({ error: 'Ingrese el precio.' }).gt(0, 'Debe ser mayor a 0.').max(99999999.99),
  stock: entero(0, 1_000_000).nullable(),
  disponible: z.boolean(),
});
export type ProductoForm = z.infer<typeof productoSchema>;

export const mesaSchema = z.object({
  numero: entero(1, 999),
  capacidad: entero(1, 50),
  zona: z.string().max(60).optional(),
  activa: z.boolean(),
});
export type MesaForm = z.infer<typeof mesaSchema>;

/** `register(campo, { setValueAs: numeroONulo })` para campos numéricos opcionales. */
export const numeroONulo = (v: unknown) => (v === '' || v === null ? null : Number(v));
