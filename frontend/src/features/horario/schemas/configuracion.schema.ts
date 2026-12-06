import { z } from 'zod';

const entero = (min: number, max: number) =>
  z.number({ error: 'Ingrese un número.' }).int().min(min).max(max);

export const configuracionSchema = z.object({
  corte_pedidos_minutos: entero(0, 240),
  limite_personas_grupo: entero(1, 100),
  duracion_reserva_minutos: entero(15, 480),
  cancelacion_reserva_horas: entero(0, 72),
  minutos_sin_pago: entero(5, 240),
  entrega_domicilio: z.boolean(),
  pedido_minimo_domicilio: z.number({ error: 'Ingrese un monto.' }).min(0).max(9999),
  envio_gratis_desde: z.number().gt(0).max(9999).nullable(),
});
export type ConfiguracionForm = z.infer<typeof configuracionSchema>;

export const zonaSchema = z.object({
  nombre: z.string().trim().min(2, 'Mínimo 2 caracteres.').max(100),
  costo: z.number({ error: 'Ingrese el costo.' }).min(0).max(999),
  activa: z.boolean(),
});
export type ZonaForm = z.infer<typeof zonaSchema>;

export const cierreSchema = z.object({
  fecha: z.string().regex(/^\d{4}-\d{2}-\d{2}$/, 'Elija una fecha.'),
  motivo: z.string().trim().min(3, 'Mínimo 3 caracteres.').max(200),
});
export type CierreForm = z.infer<typeof cierreSchema>;
